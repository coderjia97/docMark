<?php

namespace Script\Handle;

use RuntimeException;
use Script\Strategy\WatermarkStrategy;
use Script\Tool\TiledWatermark;
use setasign\Fpdi\Fpdi;

trait PdfWatermarkGenerator
{
    private WatermarkStrategy $strategy;

    /**
     * @param WatermarkStrategy $strategy
     * @return void
     */
    public function setStrategy(WatermarkStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    /**
     * @param string $sourcePath
     * @param string $targetPath
     * @param array $settings
     * @return string
     */
    public function addWatermark(
        string $sourcePath,
        string $targetPath,
        array  $settings = [],
    ): string
    {
        if (!$this->strategy) {
            throw new RuntimeException("水印策略未设置");
        }

        try {
            $photoName = $this->strategy->apply($sourcePath, $targetPath, $settings);
            if (!file_exists($photoName)) {
                throw new RuntimeException("生成背景水印图片失败: $photoName 不存在");
            }
        } catch (\Throwable $e) {
            throw new RuntimeException("生成背景水印失败: " . $e->getMessage());
        }

        $pdf = new Fpdi();
        try {
            $pageCount = $pdf->setSourceFile($sourcePath);
        } catch (\Throwable $e) {
            throw new RuntimeException("加载 PDF 文件失败: " . $e->getMessage());
        }

        try {
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);

                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);

                $pdf->useTemplate($templateId);
                $pdf->image($photoName, 0, 0, $size['width'], $size['height']);
            }
        } catch (\Throwable $e) {
            throw new RuntimeException("导入 PDF 页面或添加水印失败: " . $e->getMessage());
        }

        if (is_dir($targetPath)) {
            $fileName = time() . rand(100, 999) . '.pdf';
            $finalPath = rtrim($targetPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;
        } else {
            $finalPath = $targetPath;
        }

        $this->saveFile($pdf, $finalPath);
        if (!file_exists($finalPath)) {
            throw new RuntimeException("水印生成失败，文件未生成: $finalPath");
        }

        return $finalPath;
    }

    /**
     * 保存生成的 PDF 文件
     *
     * @param Fpdi $pdf
     * @param string $targetPath
     * @return void
     */
    private function saveFile(Fpdi $pdf, string $targetPath): void
    {
        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // 输出 PDF 到指定路径
        $pdf->Output($targetPath, 'F');
    }
}