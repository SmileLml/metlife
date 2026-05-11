<?php
/**
 * The control file of weekly module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     business(商业软件)
 * @author      ChenTao<chentao@easycorp.ltd>
 * @package     weekly
 * @link        https://www.zentao.net
 */
helper::importControl('weekly');
class myWeekly extends weekly
{
    /**
     * Export weekly report.
     *
     * @param  int    $docID
     * @access public
     * @return string
     */
    public function exportReport($docID)
    {
        $mht     = $this->app->loadClass('mhtFileMaker');
        $doc     = $this->loadModel('doc')->getByID($docID);
        $content = $doc->content;

        /* 匹配出图片网址，根据网址获取图片真实路径，将图片变成base64格式数据，然后替换网址。 */
        /* Replace image to base64 data. */
        $this->loadModel('file');
        $imageList            = array();
        $fileReg['GET']       = '/^\/index\.php\?m=file&f=ajaxQuery&fileID=(\d+|[\w=]+)/i';
        $fileReg['PATH_INFO'] = '/^\/file-ajaxQuery-(\d+|[\w=]+)/i';
        preg_match_all('/<img +src="([^"]+)"[^>]*>/i', $content, $matches);
        if(isset($matches[1]))
        {
            foreach($matches[1] as $i => $fileSrc)
            {
                /* 根据图片网址，匹配出图片 id/gid。然后查找图片真实路径。 */
                preg_match($fileReg['GET'], str_replace('&amp;', '&', $fileSrc), $out);
                if(!isset($out[1])) preg_match($fileReg['PATH_INFO'], $fileSrc, $out);
                if(isset($out[1]))
                {
                    $fileID = $out[1];
                    if(is_numeric($fileID))
                    {
                        $file = $this->file->getById((int)$fileID);
                    }
                    else
                    {
                        $gid = base64_decode($fileID);
                        if(strpos($gid, 'g-') == 0) $gid = substr($gid, 2);
                        $file = $this->file->getByGid($gid);
                    }

                    $realFilePath = $this->file->saveAsTempFile($file);
                    if(file_exists($realFilePath))
                    {
                        $imageList[] = array('filePath' => $realFilePath, 'content' => file_get_contents($realFilePath), 'mime' => $mht->GetMimeType($realFilePath));
                        $replaced    = str_replace($fileSrc, $realFilePath, $matches[0][$i]);
                        $content     = str_replace($matches[0][$i], $replaced, $content);
                    }
                }
            }
        }

        /* Replace link. Add domain for link. */
        preg_match_all('/<a +href="([^"]+)"[^>]*>/i', $content, $matches);
        if(isset($matches[1]))
        {
            $sysUrl = common::getSysURL();
            foreach($matches[1] as $i => $href)
            {
                $replaced = strpos($href, $this->config->webRoot) === 0 ? $sysUrl . $href : '';
                if($replaced) $content = str_replace($href, $replaced, $content);
            }
        }

        /* Replace chart. */
        if($_POST)
        {
            $charts = $this->post->charts;
            if($charts)
            {
                $imgMaxWidth  = 0;
                $imgMaxHeight = 0;
                $imgDataList  = array();
                foreach($charts as $blockID => $chart)
                {
                    if($chart['type'] != 'image') continue;
                    $position = strpos($chart['data'], 'base64,');
                    if($position === false) continue;

                    $imageData = base64_decode(substr($chart['data'], $position + 7));
                    $imgDataList[$blockID] = $imageData;

                    list($width, $height) = getimagesizefromstring($imageData);
                    if($imgMaxWidth  < $width)  $imgMaxWidth  = $width;
                    if($imgMaxHeight < $height) $imgMaxHeight = $height;
                }

                foreach($charts as $blockID => $chart)
                {
                    $replaced = '';
                    if($chart['type'] == 'image')
                    {
                        if(!isset($imgDataList[$blockID]))
                        {
                            $replaced = "<div>{$chart['data']}</div>";
                        }
                        else
                        {
                            /* 对齐图片大小，将图片放到统一的画布上。 */
                            $canvas = imagecreatetruecolor($imgMaxWidth, $imgMaxHeight);

                            /* 设置白色背景。 */
                            $bgColor = imagecolorallocate($canvas, 255, 255, 255);
                            imagefill($canvas, 0, 0, $bgColor);

                            $image  = imagecreatefromstring($imgDataList[$blockID]);
                            $width  = imagesx($image);
                            $height = imagesy($image);
                            $x      = round(($imgMaxWidth  - $width) / 2);
                            $y      = round(($imgMaxHeight - $height) / 2);
                            imagecopy($canvas, $image, $x, $y, 0, 0, $width, $height); // 将图片复制到画布上

                            /* 保存为 png，获取图片数据。 */
                            ob_start();
                            imagepng($canvas);
                            $imageData = ob_get_clean();

                            $imagePath     = "/image_{$blockID}.png";
                            $smalledHeight = round(600 / $imgMaxWidth * $imgMaxHeight);
                            $imageList[]   = array('filePath' => $imagePath, 'content' => $imageData, 'mime' => 'image/png');
                            $replaced      = '<div><img width="600" height="' . $smalledHeight . '" src="' . $imagePath . '" /></div>';
                        }
                    }
                    if($chart['type'] == 'table') $replaced = '<div>' . $chart['data'] . '</div>';
                    if($chart['type'] == 'gantt') $replaced = '<a href="' . $chart['data'] . '">' . $chart['data'] . '</a>';
                    if(empty($replaced) && !empty($chart['data'])) $replaced = '<div>' . $chart['data'] . '</div>';
                    $content = preg_replace("/<a [^>]+>exportZentaoChart_{$blockID}<\/a>/", $replaced, $content);
                }
            }
        }

        $content = preg_replace('/<code class="affine-zui-holder" [^>]*>([^<]+)<\/code>/', ' $1 ', $content);

        $xml     = '<!--[if gte mso 9]><xml><w:WordDocument><w:View>Normal</w:View><w:Zoom>0</w:Zoom></w:WordDocument></xml><![endif]-->';
        $header  = '<head><meta charset="UTF-8" /><title>' . $doc->title . '</title>' . $xml . '<style>table { border-collapse: collapse; border:1px solid #000; width:100%; }table tr th, table tr td { border: 1px solid #000; padding: 4px 8px; }</style></head>';
        $content = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns:m="http://schemas.microsoft.com/office/2004/12/omml" xmlns="http://www.w3.org/TR/REC-html40">' . $header . '<body><h2 style="text-align:center">' . $doc->title . '</h2>' . $content . '</body></html>';

        $mht->AddContents("tmp.html", 'text/html', $content);
        foreach($imageList as $image) $mht->AddContents($image['filePath'], $image['mime'], $image['content']);
        $content = $mht->GetFile();

        $this->file->sendDownHeader($doc->title, 'doc', $content);
    }
}