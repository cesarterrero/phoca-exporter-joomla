<?php
defined('_JEXEC') or die;

class PhocaExporterController extends JControllerLegacy {

    public function display($cachable = false, $urlparams = []) {
        JFactory::getApplication()->input->set('view', 'export');
        parent::display($cachable, $urlparams);
    }

    public function save_prefix() {
        $this->checkAjaxToken();
        $prefix = JFactory::getApplication()->input->getString('prefix', '');
        $this->sendJson($this->getModel('Export')->savePrefix($prefix));
    }

    public function diagnose() {
        $this->checkAjaxToken();
        $this->sendJson($this->getModel('Export')->diagnose());
    }

    public function analyze() {
        $this->checkAjaxToken();
        $this->sendJson($this->getModel('Export')->analyze());
    }

    public function process_chunk() {
        $this->checkAjaxToken();
        $offset = (int) JFactory::getApplication()->input->get('offset', 0);
        $this->sendJson($this->getModel('Export')->processChunk($offset));
    }

    public function build_zip() {
        $this->checkAjaxToken();
        $this->sendJson($this->getModel('Export')->buildZip());
    }

    public function clear_session() {
        $this->checkAjaxToken();
        JFactory::getSession()->clear('phoca_export_zip_path');
        JFactory::getSession()->clear('phoca_export_zip_url');
        JFactory::getSession()->clear('phoca_custom_prefix');
        $this->sendJson(['success' => true]);
    }

    public function download_zip() {
        JSession::checkToken('get') or JSession::checkToken() or jexit('Token inválido');
        $zipPath = $this->getModel('Export')->getZipPath();
        if (!$zipPath || !file_exists($zipPath)) {
            JFactory::getApplication()->enqueueMessage('ZIP no encontrado.', 'error');
            $this->setRedirect(JRoute::_('index.php?option=com_phocaexporter', false));
            return;
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="phoca-export-' . date('Y-m-d') . '.zip"');
        header('Content-Length: ' . filesize($zipPath));
        ob_end_clean();
        readfile($zipPath);
        @unlink($zipPath);
        JFactory::getApplication()->close();
    }

    private function checkAjaxToken() {
        if (!JSession::checkToken('get') && !JSession::checkToken()) {
            $this->sendJson(['success' => false, 'error' => 'Token inválido']);
        }
    }

    private function sendJson(array $data) {
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        JFactory::getApplication()->close();
    }
}
