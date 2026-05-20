<?php
defined('_JEXEC') or die;

class PhocaExporterModelExport extends JModelLegacy {

    const CHUNK_SIZE      = 5;    // Categorías raíz por request
    const FILE_CHUNK_SIZE = 30;   // Archivos a copiar por request
    const EXPORT_FOLDER   = 'phoca_exporter_tmp';

    private $db;
    private $exportDir;

    public function __construct() {
        parent::__construct();
        $this->db        = JFactory::getDbo();
        $this->exportDir = JPATH_ROOT . '/phocadownload/phoca_exporter_tmp';
        $this->ensureExportDir();
    }

    // ─────────────────────────────────────────────────────────────
    // PREFIJO CONFIGURABLE
    // ─────────────────────────────────────────────────────────────

    private function getActivePrefix() {
        $custom = trim(JFactory::getSession()->get('phoca_custom_prefix', ''));
        return $custom ?: $this->db->getPrefix();
    }

    private function tbl($table) {
        return str_replace('#__', $this->getActivePrefix(), $table);
    }

    public function savePrefix($prefix) {
        $prefix = trim($prefix);
        JFactory::getSession()->set('phoca_custom_prefix', $prefix);
        return ['success' => true, 'prefix' => $prefix ?: $this->db->getPrefix()];
    }

    // ─────────────────────────────────────────────────────────────
    // DIAGNÓSTICO
    // ─────────────────────────────────────────────────────────────

    public function diagnose() {
        try {
            $prefix = $this->getActivePrefix();

            $expected = ['#__phocadownload_categories', '#__phocadownload'];
            $tablas = [];
            foreach ($expected as $tpl) {
                $real   = $this->tbl($tpl);
                $existe = false;
                try {
                    $this->db->setQuery("SHOW TABLES LIKE " . $this->db->quote($real));
                    $existe = (bool) $this->db->loadResult();
                } catch (Exception $e) {}
                $tablas[] = ['esperada' => $tpl, 'real' => $real, 'existe' => $existe];
            }

            $this->db->setQuery("SHOW TABLES LIKE " . $this->db->quote('%phoca%'));
            $todasPhoca = $this->db->loadColumn() ?: [];

            $camposArchivos = [];
            try {
                $this->db->setQuery("DESCRIBE `" . $this->tbl('#__phocadownload') . "`");
                $cols = $this->db->loadAssocList() ?: [];
                $camposArchivos = array_column($cols, 'Field');
            } catch (Exception $e) {}

            $this->db->setQuery("SELECT parent_id, COUNT(*) as total FROM `" . $this->tbl('#__phocadownload_categories') . "` WHERE published = 1 GROUP BY parent_id ORDER BY total DESC LIMIT 10");
            $parentDistrib = $this->db->loadAssocList() ?: [];

            $totalConCat = 0;
            $totalSinCat = 0;
            if (in_array('catid', $camposArchivos)) {
                $this->db->setQuery("SELECT COUNT(*) FROM `" . $this->tbl('#__phocadownload') . "` WHERE published = 1 AND catid > 0");
                $totalConCat = (int) $this->db->loadResult();
                $this->db->setQuery("SELECT COUNT(*) FROM `" . $this->tbl('#__phocadownload') . "` WHERE published = 1 AND (catid = 0 OR catid IS NULL)");
                $totalSinCat = (int) $this->db->loadResult();
            }

            return [
                'success'             => true,
                'prefix'              => $prefix,
                'prefix_joomla'       => $this->db->getPrefix(),
                'prefix_custom'       => trim(JFactory::getSession()->get('phoca_custom_prefix', '')),
                'tablas'              => $tablas,
                'otras_tablas_phoca'  => $todasPhoca,
                'campos_archivos'     => $camposArchivos,
                'parent_distribucion' => $parentDistrib,
                'archivos_con_catid'  => $totalConCat,
                'archivos_sin_catid'  => $totalSinCat,
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ─────────────────────────────────────────────────────────────
    // ANÁLISIS
    // ─────────────────────────────────────────────────────────────

    public function analyze() {
        try {
            $totalCats   = $this->countCategories();
            $totalFiles  = $this->countFiles();
            $chunks      = (int) ceil($totalCats / self::CHUNK_SIZE);
            return [
                'success'          => true,
                'total_categorias' => $totalCats,
                'total_archivos'   => $totalFiles,
                'total_chunks'     => $chunks,
                'chunk_size'       => self::CHUNK_SIZE,
                'prefix_activo'    => $this->getActivePrefix(),
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function countCategories() {
        $this->db->setQuery("SELECT COUNT(*) FROM `" . $this->tbl('#__phocadownload_categories') . "` WHERE published = 1");
        return (int) $this->db->loadResult();
    }

    private function countFiles() {
        $this->db->setQuery("SELECT COUNT(*) FROM `" . $this->tbl('#__phocadownload') . "` WHERE published = 1");
        return (int) $this->db->loadResult();
    }

    // ─────────────────────────────────────────────────────────────
    // PROCESAMIENTO EN CHUNKS
    // ─────────────────────────────────────────────────────────────

    public function processChunk($offset) {
        try {
            $catTable = $this->tbl('#__phocadownload_categories');
            $this->db->setQuery("SELECT id FROM `{$catTable}` WHERE published = 1 AND parent_id = 0 ORDER BY ordering ASC", $offset, self::CHUNK_SIZE);
            $rootIds = $this->db->loadColumn();

            if (empty($rootIds)) {
                return ['success' => true, 'done' => true, 'categorias_procesadas' => 0];
            }

            $chunkData = [];
            foreach ($rootIds as $rootId) {
                $category    = $this->getCategoryById($rootId);
                $chunkData[] = $this->buildCategoryTree($category, '');
            }

            $chunkFile = $this->exportDir . DIRECTORY_SEPARATOR . 'chunk_' . $offset . '.json';
            file_put_contents($chunkFile, json_encode($chunkData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            return [
                'success'               => true,
                'done'                  => false,
                'categorias_procesadas' => count($rootIds),
                'next_offset'           => $offset + self::CHUNK_SIZE,
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ─────────────────────────────────────────────────────────────
    // ÁRBOL DE CATEGORÍAS
    // ─────────────────────────────────────────────────────────────

    private function buildCategoryTree(array $category, $parentBreadcrumb) {
        $breadcrumb = $parentBreadcrumb
            ? $parentBreadcrumb . ' > ' . $category['title']
            : $category['title'];

        $item = [
            'id'                 => (int) $category['id'],
            'nombre'             => $this->sanitizeText($category['title']),
            'slug'               => $this->sanitizeSlug($category['alias']),
            'descripcion'        => $this->sanitizeText($category['description'] ?? ''),
            'categoria_padre_id' => $category['parent_id'] ? (int) $category['parent_id'] : null,
            'ruta_completa'      => $breadcrumb,
            'archivos'           => $this->getCategoryFiles((int) $category['id']),
            'subcategorias'      => [],
        ];

        foreach ($this->getChildCategories((int) $category['id']) as $child) {
            $item['subcategorias'][] = $this->buildCategoryTree($child, $breadcrumb);
        }

        return $item;
    }

    private function getCategoryById($id) {
        $this->db->setQuery("SELECT * FROM `" . $this->tbl('#__phocadownload_categories') . "` WHERE id = " . (int) $id);
        return $this->db->loadAssoc();
    }

    private function getChildCategories($parentId) {
        $this->db->setQuery("SELECT * FROM `" . $this->tbl('#__phocadownload_categories') . "` WHERE published = 1 AND parent_id = " . (int) $parentId . " ORDER BY ordering ASC");
        return $this->db->loadAssocList() ?: [];
    }

    // ─────────────────────────────────────────────────────────────
    // ARCHIVOS
    // ─────────────────────────────────────────────────────────────

    private function getCategoryFiles($categoryId) {
        $this->db->setQuery("SELECT * FROM `" . $this->tbl('#__phocadownload') . "` WHERE published = 1 AND catid = " . (int) $categoryId . " ORDER BY ordering ASC");
        $files = $this->db->loadAssocList() ?: [];

        $baseUrl = rtrim(JUri::root(), '/');

        $result = [];
        foreach ($files as $file) {
            // Construir URL pública directa del archivo
            $urlDirecta = $baseUrl . '/phocadownload/' . ltrim($file['filename'], '/');

            $result[] = [
                'id'            => (int) $file['id'],
                'nombre'        => $this->sanitizeText($file['title']),
                'filename'      => $file['filename'],
                'url_directa'   => $urlDirecta,
                'descripcion'   => $this->sanitizeText($file['description'] ?? ''),
                'mime_type'     => $this->getMimeType($file['filename']),
            ];
        }
        return $result;
    }





    // ─────────────────────────────────────────────────────────────
    // ZIP
    // ─────────────────────────────────────────────────────────────

    public function buildZip() {
        try {
            $chunkFiles = glob($this->exportDir . DIRECTORY_SEPARATOR . 'chunk_*.json');
            if (empty($chunkFiles)) return ['success' => false, 'error' => 'No hay datos. Ejecuta el proceso primero.'];

            sort($chunkFiles);
            $allCategories = [];
            foreach ($chunkFiles as $file) {
                $data = json_decode(file_get_contents($file), true);
                if ($data) $allCategories = array_merge($allCategories, $data);
            }

            $totalCats  = $this->countTree($allCategories);
            $totalFiles = $this->countTreeFiles($allCategories);

            $export = [
                'metadata' => [
                    'fecha_exportacion' => date('Y-m-d H:i:s'),
                    'version'           => '1.0',
                    'total_categorias'  => $totalCats,
                    'total_archivos'    => $totalFiles,
                    'prefix_usado'      => $this->getActivePrefix(),
                ],
                'categorias' => $allCategories,
            ];

            $jsonPath = $this->exportDir . DIRECTORY_SEPARATOR . 'export.json';
            file_put_contents($jsonPath, json_encode($export, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            $readmePath = $this->exportDir . DIRECTORY_SEPARATOR . 'README.txt';
            file_put_contents($readmePath, $this->getReadmeContent($totalCats, $totalFiles));

            $zipName = 'phoca-export-' . date('Y-m-d') . '.zip';
            $zipPath = $this->exportDir . DIRECTORY_SEPARATOR . $zipName;
            $this->createZip($zipPath);

            $zipUrl = JUri::root() . 'phocadownload/phoca_exporter_tmp/' . $zipName;
            JFactory::getSession()->set('phoca_export_zip_path', $zipPath);
            JFactory::getSession()->set('phoca_export_zip_url',  $zipUrl);

            foreach ($chunkFiles as $file) @unlink($file);

            return [
                'success'          => true,
                'total_categorias' => $totalCats,
                'total_archivos'   => $totalFiles,
                'zip_size'         => $this->formatBytes(filesize($zipPath)),
                'zip_url'          => $zipUrl,
                'zip_name'         => $zipName,
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function createZip($zipPath) {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('No se pudo crear el ZIP: ' . $zipPath);
        }
        // Solo JSON y README — los archivos se descargan desde WP via URL directa
        $jsonPath = $this->exportDir . DIRECTORY_SEPARATOR . 'export.json';
        if (file_exists($jsonPath)) $zip->addFile($jsonPath, 'export.json');
        $readmePath = $this->exportDir . DIRECTORY_SEPARATOR . 'README.txt';
        if (file_exists($readmePath)) $zip->addFile($readmePath, 'README.txt');
        $zip->close();
    }

    public function getZipPath() { return JFactory::getSession()->get('phoca_export_zip_path'); }
    public function getZipUrl()  { return JFactory::getSession()->get('phoca_export_zip_url'); }

    // ─────────────────────────────────────────────────────────────
    // UTILIDADES
    // ─────────────────────────────────────────────────────────────

    private function sanitizeText($text) {
        return htmlspecialchars_decode(strip_tags($text ?? ''), ENT_QUOTES);
    }

    private function sanitizeSlug($alias) {
        $slug = mb_strtolower(trim($alias ?? ''), 'UTF-8');
        $map  = ['á'=>'a','à'=>'a','ä'=>'a','â'=>'a','é'=>'e','è'=>'e','ë'=>'e','ê'=>'e',
                 'í'=>'i','ì'=>'i','ï'=>'i','î'=>'i','ó'=>'o','ò'=>'o','ö'=>'o','ô'=>'o',
                 'ú'=>'u','ù'=>'u','ü'=>'u','û'=>'u','ñ'=>'n'];
        $slug = strtr($slug, $map);
        $slug = preg_replace('/[^a-z0-9\-_]/', '-', $slug);
        return trim(preg_replace('/-+/', '-', $slug), '-');
    }

    private function sanitizeFilename($filename) {
        $info = pathinfo($filename);
        $ext  = isset($info['extension']) ? '.' . strtolower($info['extension']) : '';
        $name = mb_strtolower($info['filename'], 'UTF-8');
        $map  = ['á'=>'a','à'=>'a','ä'=>'a','é'=>'e','è'=>'e','ë'=>'e',
                 'í'=>'i','ì'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','ö'=>'o',
                 'ú'=>'u','ù'=>'u','ü'=>'u','ñ'=>'n'];
        $name = strtr($name, $map);
        $name = preg_replace('/[^a-z0-9\-_\.]/', '-', $name);
        return trim(preg_replace('/-+/', '-', $name), '-') . $ext;
    }

    private function resolveNameConflict($dir, $filename) {
        if (!file_exists($dir . DIRECTORY_SEPARATOR . $filename)) return $filename;
        $info = pathinfo($filename);
        $ext  = isset($info['extension']) ? '.' . $info['extension'] : '';
        $base = $info['filename'];
        $i    = 1;
        while (file_exists($dir . DIRECTORY_SEPARATOR . $base . '-' . $i . $ext)) $i++;
        return $base . '-' . $i . $ext;
    }

    private function getMimeType($filename) {
        $map = ['pdf'=>'application/pdf','doc'=>'application/msword',
            'docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'=>'application/vnd.ms-excel',
            'xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'csv'=>'text/csv','ppt'=>'application/vnd.ms-powerpoint',
            'pptx'=>'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png',
            'zip'=>'application/zip','txt'=>'text/plain'];
        return $map[strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }

    private function ensureExportDir() {
        if (!is_dir($this->exportDir)) mkdir($this->exportDir, 0755, true);
        $filesDir = $this->exportDir . DIRECTORY_SEPARATOR . 'files';
        if (!is_dir($filesDir)) mkdir($filesDir, 0755, true);
    }

    private function formatBytes($bytes) {
        if ($bytes >= 1073741824) return round($bytes/1073741824, 2).' GB';
        if ($bytes >= 1048576)    return round($bytes/1048576, 2).' MB';
        if ($bytes >= 1024)       return round($bytes/1024, 2).' KB';
        return $bytes.' B';
    }

    private function countTree(array $cats) {
        $n = 0;
        foreach ($cats as $c) { $n++; if (!empty($c['subcategorias'])) $n += $this->countTree($c['subcategorias']); }
        return $n;
    }

    private function countTreeFiles(array $cats) {
        $n = 0;
        foreach ($cats as $c) { $n += count($c['archivos'] ?? []); if (!empty($c['subcategorias'])) $n += $this->countTreeFiles($c['subcategorias']); }
        return $n;
    }

    private function getReadmeContent($totalCats, $totalFiles) {
        return "PHOCA DOWNLOAD EXPORTER\n========================\n\n"
             . "Fecha: " . date('Y-m-d H:i:s') . "\n"
             . "Prefijo BD usado: " . $this->getActivePrefix() . "\n"
             . "Total categorias: $totalCats\n"
             . "Total archivos: $totalFiles\n\n"
             . "Instrucciones:\n"
             . "1. Descarga este ZIP\n"
             . "2. Ve a WordPress -> Herramientas -> Phoca Importer\n"
             . "3. Sube o selecciona el ZIP y sigue las instrucciones\n";
    }
}
