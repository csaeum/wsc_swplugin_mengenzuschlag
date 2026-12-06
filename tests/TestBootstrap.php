<?php declare(strict_types=1);

use Shopware\Core\TestBootstrapper;

$loader = (new TestBootstrapper())
    ->addCallingPlugin()
    ->addActivePlugins('WSC_SWPlugin_MengenZuschlag')
    ->setForceInstallPlugins(true)
    ->bootstrap()
    ->getClassLoader();

$loader->addPsr4('WSC\\WSC_SWPlugin_MengenZuschlag\\Tests\\', __DIR__);
