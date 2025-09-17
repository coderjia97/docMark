<?php

namespace Script\Command;

use Carbon\Carbon;
use Psr\Container\ContainerInterface;
use Script\Handle\PdfWatermarkGenerator;
use Script\Strategy\TextWatermarkStrategy;
use Script\Tool\FileValidator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SimpleTextWatermark extends Command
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
        $this->setName('simple:text:mark')
            ->addArgument('sourcePath', InputArgument::REQUIRED, '原文件地址')
            ->addArgument('targetPath', InputArgument::REQUIRED, '目标地址')
            ->addOption(
                'text',
                null,
                InputOption::VALUE_OPTIONAL,
                '水印内容 默认docmark',
                'docmark'
            )
            ->addUsage("--sourcePath=/user/a.pdf /user")
            ->setDescription('简单对PDF文件做一个文字水印标记')
            ->setHelp('PDF水印文字标记');
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sourcePath = $input->getArgument('sourcePath');
        $targetPath = $input->getArgument('targetPath');
        $text = $input->getOption('text');

        try {
            $this->check($sourcePath, $targetPath);
            $this->setStrategy($this->app->get(TextWatermarkStrategy::class));
            $result = $this->addWatermark($sourcePath, $targetPath, ['text' => $text]);
        } catch (\Throwable $e) {
            $output->writeln(Carbon::now()->toDateString() . $e->getMessage());
            return self::FAILURE;
        }

        $output->writeln(Carbon::now()->toDateString() . "：水印标记完成 文件地址：" . $result);
        return self::SUCCESS;
    }
}