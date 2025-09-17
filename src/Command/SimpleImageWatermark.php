<?php

namespace Script\Command;

use Carbon\Carbon;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Script\Handle\PdfWatermarkGenerator;
use Script\Strategy\ImageWatermarkStrategy;
use Script\Tool\FileValidator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SimpleImageWatermark extends Command
{
    use FileValidator;
    use PdfWatermarkGenerator;

    /**
     * @param ContainerInterface $app
     */
    public function __construct(
        private ContainerInterface $app
    )
    {
        parent::__construct();
    }

    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setName('simple:image:mark')
            ->addArgument('sourcePath', InputArgument::REQUIRED, '原文件地址')
            ->addArgument('targetPath', InputArgument::REQUIRED, '目标地址')
            ->addOption(
                'image',
                null,
                InputOption::VALUE_OPTIONAL,
                '水印图片地址 默认/app/static/image/logo.png',
                './static/image/logo.png'
            )
            ->setDescription('简单对PDF文件做一个图片标记')
            ->setHelp('PDF水印图片标记');
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sourcePath = $input->getArgument('sourcePath');
        $targetPath = $input->getArgument('targetPath');
        $image = $input->getOption('image');

        $this->check($sourcePath, $targetPath);
        $this->setStrategy($this->app->get(ImageWatermarkStrategy::class));
        $result = $this->addWatermark($sourcePath, $targetPath, ['logo_img' => $image]);

        $output->writeln(Carbon::now()->toDateString() . "：水印标记完成 文件地址：" . $result);
        return self::SUCCESS;
    }
}