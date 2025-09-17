<?php

namespace Script\Tool;

use RuntimeException;

trait FileValidator
{
    /**
     * 检查源文件和目标目录路径是否有效
     *
     * @param string $sourcePath 原文件路径
     * @param string $targetPath 目标文件路径
     * @return void
     */
    public function check(string &$sourcePath, string $targetPath): void
    {
        if (!is_file($sourcePath) || !is_readable($sourcePath)) {
            throw new RuntimeException("源文件不存在或不可读: {$sourcePath}");
        }

        $targetDir = dirname($targetPath);
        if (!is_dir($targetDir) || !is_writable($targetDir)) {
            throw new RuntimeException("目标目录不存在或不可写: {$targetDir}");
        }

        if ($this->hasGs()) {
            $pdfVersion = $this->getPdfVersion($sourcePath);
            if ($pdfVersion > 1.4) {
                $tempPath = $sourcePath . '_v1.4.pdf';
                $sourcePathEscaped = escapeshellarg($sourcePath);
                $tempPathEscaped = escapeshellarg($tempPath);

                shell_exec("gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH -sOutputFile={$tempPathEscaped} {$sourcePathEscaped}");

                if (!is_file($tempPath)) {
                    throw new RuntimeException("PDF 降级失败: {$sourcePath}");
                }

                $sourcePath = $tempPath;
            }
        }
    }

    /**
     *
     * @param string $filePath
     * @return float
     */
    protected function getPdfVersion(string $filePath): float
    {
        $fp = fopen($filePath, 'r');
        if (!$fp) return 0;

        $line = fgets($fp);
        fclose($fp);

        if (preg_match('/%PDF-(\d\.\d)/', $line, $matches)) {
            return (float)$matches[1];
        }

        return 0;
    }

    protected function hasGs(): bool
    {
        $result = shell_exec('command -v gs');
        return !empty($result);
    }
}