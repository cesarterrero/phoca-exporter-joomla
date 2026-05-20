# Phoca Download Exporter

> Joomla administrator component that exports the complete Phoca Download structure — nested categories, subcategories, and file metadata — into a lightweight ZIP containing a single JSON manifest. Physical files are **not** copied; instead, each file's public URL is included so the companion WordPress plugin can download them directly.

Developed at **OGTIC** (Dominican Republic Government Office of ICTs) as part of a migration initiative for 700+ Dominican state institution portals from Joomla to WordPress.

---

## How it works

The component reads Joomla's Phoca Download database tables, builds a full recursive category tree with file metadata (name, filename, direct URL, MIME type), and exports it as a single `export.json` inside a ZIP. No files are copied to the server — the export is fast and the ZIP stays small regardless of how many documents the portal has.

The resulting ZIP is consumed by the companion plugin: [Phoca Download Importer for WordPress](https://github.com/cesarterrero/phoca-importer-wp), which reads the JSON and downloads each file directly from its source URL.

---

## Features

- **Lightweight export** — ZIP contains only `export.json` + `README.txt`; file downloads happen on the WordPress side
- **Chunked processing** — root categories processed in groups of 5 per AJAX request; prevents server timeouts on large portals
- **Full recursive tree** — preserves complete hierarchy (N levels deep) with breadcrumb paths per category
- **Direct URL generation** — builds each file's public URL (`siteroot/phocadownload/filename`) for direct download by the importer
- **Configurable DB prefix** — supports custom table prefixes for multi-portal environments where the prefix differs from the active Joomla installation
- **Diagnostic tool** — verifies Phoca Download table existence and structure before running the export; shows column names, `parent_id` distribution, and files with/without `catid`
- **MIME type detection** — maps 15+ file extensions to correct MIME types (PDF, DOCX, XLSX, PPT, images, etc.)
- **Text sanitization** — strips HTML tags, decodes entities, and normalizes special characters in titles and descriptions
- **Slug normalization** — converts accented characters and special symbols to ASCII-safe slugs
- **Progress UI** — real-time log console with processing blocks, progress bar, and elapsed time counter
- **Session-based state** — prefix and ZIP path stored in Joomla session; safe to run multiple exports without collisions

---

## Requirements

| Requirement | Version |
|---|---|
| Joomla | 3.x / 4.x |
| PHP | 7.4+ |
| Phoca Download | Any version with `#__phocadownload` and `#__phocadownload_categories` tables |
| ZipArchive | PHP extension required |
| MySQL | 5.7+ |

---

## Installation

1. Download the latest release ZIP from the [Releases](../../releases) page
2. In Joomla admin: **Extensions → Manage → Install**
3. Upload the `com_phocaexporter.zip` file
4. Navigate to **Components → Phoca Exporter**

---

## Usage

### Step 1 — Configure prefix (optional)
If the portal you're exporting uses a custom table prefix (e.g. `rmpea_` instead of `jos_`), enter it in the **Configuración de base de datos** box and click **Aplicar**. Leave it empty to use the active site's prefix.

### Step 2 — Diagnose
Click **Ejecutar diagnóstico** to verify that the Phoca Download tables exist and are readable. The diagnostic shows:
- Whether `#__phocadownload_categories` and `#__phocadownload` exist under the active prefix
- All other `*phoca*` tables found in the database
- Column names of the files table
- Distribution of `parent_id` values (useful to confirm root categories)
- Count of files with and without a valid `catid`

### Step 3 — Analyze
Click **Analizar ahora** to count total categories, subcategories, and files. The component calculates how many processing chunks will be needed. No data is written at this step.

### Step 4 — Export
Click **Iniciar exportación**. The component processes root categories in batches of 5 via sequential AJAX calls. A progress bar and live log console show the current block and elapsed time.

### Step 5 — Download ZIP
When all chunks are processed, the component merges them into a single `export.json`, generates `README.txt`, packages both into a dated ZIP (`phoca-export-YYYY-MM-DD.zip`), and presents a download button. The ZIP is deleted from the server after download.

---

## Export format

The ZIP contains only two files:

```
phoca-export-2025-01-15.zip
├── export.json     # Full category tree + file metadata with direct URLs
└── README.txt      # Import instructions
```

`export.json` structure:

```json
{
  "metadata": {
    "fecha_exportacion": "2025-01-15 10:30:00",
    "version": "1.0",
    "total_categorias": 284,
    "total_archivos": 1847,
    "prefix_usado": "jos_"
  },
  "categorias": [
    {
      "id": 12,
      "nombre": "Transparencia",
      "slug": "transparencia",
      "descripcion": "",
      "categoria_padre_id": null,
      "ruta_completa": "Transparencia",
      "archivos": [
        {
          "id": 101,
          "nombre": "Informe Anual 2024",
          "filename": "informe-anual-2024.pdf",
          "url_directa": "https://institucion.gob.do/phocadownload/informe-anual-2024.pdf",
          "descripcion": "",
          "mime_type": "application/pdf"
        }
      ],
      "subcategorias": [...]
    }
  ]
}
```

The key field is `url_directa` — this is what the WordPress importer uses to download each file via cURL.

---

## Architecture

```
com_phocaexporter/
├── phocaexporter.xml                        # Joomla component manifest
├── admin/
│   ├── phocaexporter.php                    # Component entry point
│   ├── controller.php                       # AJAX action handlers
│   ├── models/
│   │   └── export.php                       # Core logic: diagnosis, analysis, chunked processing, ZIP
│   └── views/export/
│       ├── view.html.php                    # View class
│       └── tmpl/default.php                 # Admin UI (jQuery + progress bar + log console)
└── site/
    └── phocaexporter.php                    # Front-end entry (returns 403)
```

### Processing flow

```
Browser                          Joomla Server
   │                                   │
   ├── POST analyze ─────────────────► count cats / files / chunks
   │◄── {total_categorias, chunks} ───│
   │
   ├── POST process_chunk?offset=0 ──► build tree for root cats 0-4
   │                                   save chunk_0.json
   │◄── {next_offset: 5} ────────────│
   │
   ├── POST process_chunk?offset=5 ──► build tree for root cats 5-9
   │◄── {next_offset: 10} ───────────│
   │  ... (one request per chunk) ...
   │
   ├── POST build_zip ───────────────► merge all chunk_N.json
   │                                   write export.json + README.txt
   │                                   create phoca-export-DATE.zip
   │                                   delete chunk files
   │◄── {zip_url, zip_size, ...} ────│
   │
   ├── GET download_zip ─────────────► stream ZIP, delete from server
```

---

## Configuration

Key constants in `admin/models/export.php`:

```php
const CHUNK_SIZE = 5;  // Root categories per AJAX request
```

Export directory (relative to Joomla root):
```
/phocadownload/phoca_exporter_tmp/
```

---

## Project context

Built for OGTIC to migrate multiple Dominican government institutional portals from Joomla to a standardized WordPress platform deployed across 700+ state institutions. The lightweight approach (JSON + URLs only) was chosen specifically because government servers often have restricted disk space and the files are already publicly accessible via HTTP.

---

## Companion tool

This component is designed to work together with the WordPress importer plugin:

👉 [phoca-importer-wp](https://github.com/cesarterrero/phoca-importer-wp)

---

## Author

**Cesar Terrero** — WordPress & PHP Developer  
[cesarterrero.dev](https://cesarterrero.dev) · [LinkedIn](https://linkedin.com/in/cesarterrero) · [GitHub](https://github.com/cesarterrero)

---

## License

GPL v2 or later — consistent with Joomla's licensing requirements.
