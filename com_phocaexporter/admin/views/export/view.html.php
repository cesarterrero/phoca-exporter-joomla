<?php
defined('_JEXEC') or die;

class PhocaExporterViewExport extends JViewLegacy {
    public function display($tpl = null) {
        $this->token = JSession::getFormToken();
        parent::display($tpl);
    }
}
