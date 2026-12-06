<?php

declare(strict_types=1);

namespace GrumphpPhpdd;

use GrumPHP\Runner\TaskResult;
use GrumPHP\Runner\TaskResultInterface;
use GrumPHP\Task\AbstractExternalTask;
use GrumPHP\Task\Config\ConfigOptionsResolver;
use GrumPHP\Task\Context\ContextInterface;
use GrumPHP\Task\Context\GitPreCommitContext;
use GrumPHP\Task\Context\RunContext;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Runs PhpDeprecationDetector (phpdd) on the changed files.
 */
final class Phpdd extends AbstractExternalTask
{
    public static function getConfigurableOptions(): ConfigOptionsResolver
    {
        $resolver = new OptionsResolver();

        $resolver->setDefaults([
            'files' => [],
            'target' => '',
            'after' => '',
            'exclude' => [],
            'max_size' => '',
            'file_extensions' => [
                'php',
                'php5',
                'phtml',
            ],
            'skip_checks' => [],
        ]);

        $resolver->addAllowedTypes('files', ['array']);
        $resolver->addAllowedTypes('target', ['string', 'null']);
        $resolver->addAllowedTypes('after', ['string', 'null']);
        $resolver->addAllowedTypes('exclude', ['array']);
        $resolver->addAllowedTypes('max_size', ['string', 'null']);
        $resolver->addAllowedTypes('file_extensions', ['array']);
        $resolver->addAllowedTypes('skip_checks', ['array']);

        return ConfigOptionsResolver::fromOptionsResolver($resolver);
    }

    public function canRunInContext(ContextInterface $context): bool
    {
        return $context instanceof GitPreCommitContext || $context instanceof RunContext;
    }

    public function run(ContextInterface $context): TaskResultInterface
    {
        $config = $this->getConfig()->getOptions();

        $files = $context->getFiles();
        if ($config['files'] !== []) {
            $files = $files->paths($config['files']);
        }
        $files = $files->extensions($config['file_extensions']);

        if (\count($files) === 0) {
            return TaskResult::createSkipped($this, $context);
        }

        $arguments = $this->processBuilder->createArgumentsForCommand('phpdd');
        $arguments->addFiles($files);
        $arguments->add('--no-interaction');
        $arguments->addOptionalCommaSeparatedArgument('--file-extensions=%s', $config['file_extensions']);
        $arguments->addOptionalCommaSeparatedArgument('--exclude=%s', $config['exclude']);
        $arguments->addOptionalCommaSeparatedArgument('--skip-checks=%s', $config['skip_checks']);
        foreach (['target', 'after', 'max_size'] as $option) {
            if ((string) $config[$option] !== '') {
                $arguments->add(\sprintf('--%s=%s', str_replace('_', '-', $option), $config[$option]));
            }
        }

        $process = $this->processBuilder->buildProcess($arguments);
        $process->run();

        if (!$process->isSuccessful()) {
            return TaskResult::createFailed($this, $context, $this->formatter->format($process));
        }

        return TaskResult::createPassed($this, $context);
    }
}
