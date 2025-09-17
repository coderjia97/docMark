<?php

namespace Script\Strategy;

interface WatermarkStrategy
{
    public function apply(string $sourcePath, string $targetPath, array $settings = []): string;
}