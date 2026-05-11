<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Export a mini program as zip file.
     *
     * @param string $appID
     * @access public
     * @return void
     */
    public function exportMiniProgram($appID)
    {
        $program = $this->ai->getMiniProgramByID($appID);
        if($program->builtIn == '1') exit;
        $json     = $this->ai->createZtAppJson($appID);
        $zip      = $this->ai->createZtAppZip($json);
        $fileName = "{$program->name}.ztapp.zip";

        header('Content-Type: application/zip');
        header('Content-Transfer-Encoding: binary');
        header('Content-Disposition: attachment; filename="' . rawurlencode($fileName) . '"; filename*=UTF-8\'\'' . rawurlencode($fileName));
        header('Content-Length: ' . filesize($zip));
        readfile($zip);
        unlink($zip);
        exit;
    }
}
