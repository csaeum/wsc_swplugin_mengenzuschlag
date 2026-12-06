<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_mengenzuschlag.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSC_SWPlugin_MengenZuschlag;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\DeactivateContext;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;
use Symfony\Component\DependencyInjection\ContainerInterface;
use WSC\WSC_SWPlugin_MengenZuschlag\Service\CustomFieldsInstaller;

class WSC_SWPlugin_MengenZuschlag extends Plugin
{
    public function install(InstallContext $installContext): void
    {
        $this->ensureSurchargeTypeTable();
        $this->ensureSurchargeTypeTranslationTable();
        $this->getCustomFieldsInstaller()->install($installContext->getContext());
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);
        $this->dropPluginTables();
    }

    public function activate(ActivateContext $activateContext): void
    {
        $this->getCustomFieldsInstaller()->addRelations($activateContext->getContext());
    }

    public function deactivate(DeactivateContext $deactivateContext): void
    {
    }

    public function update(UpdateContext $updateContext): void
    {
        $this->ensureSurchargeTypeTable();
        $this->ensureSurchargeTypeTranslationTable();
        $this->migrateFieldsToTranslations();
        $this->ensureTaxIdColumn();
        $this->ensureIconMediaIdColumn();
        $this->getCustomFieldsInstaller()->install($updateContext->getContext());
        $this->getCustomFieldsInstaller()->addRelations($updateContext->getContext());
    }

    public function postInstall(InstallContext $installContext): void
    {
    }

    public function postUpdate(UpdateContext $updateContext): void
    {
    }

    private function getCustomFieldsInstaller(): CustomFieldsInstaller
    {
        $container = $this->requireContainer();

        if ($container->has(CustomFieldsInstaller::class)) {
            $installer = $container->get(CustomFieldsInstaller::class);
            if ($installer instanceof CustomFieldsInstaller) {
                return $installer;
            }
        }

        return new CustomFieldsInstaller(
            $this->getRepository('custom_field_set.repository'),
            $this->getRepository('custom_field_set_relation.repository'),
            $this->getRepository('custom_field.repository')
        );
    }

    private function requireContainer(): ContainerInterface
    {
        if ($this->container === null) {
            throw new \RuntimeException('The service container is not available.');
        }

        return $this->container;
    }

    private function getConnection(): Connection
    {
        $connection = $this->requireContainer()->get(Connection::class);
        if (!$connection instanceof Connection) {
            throw new \RuntimeException('The database connection is not available.');
        }

        return $connection;
    }

    /**
     * @return EntityRepository<EntityCollection<Entity>>
     */
    private function getRepository(string $serviceId): EntityRepository
    {
        $repository = $this->requireContainer()->get($serviceId);
        if (!$repository instanceof EntityRepository) {
            throw new \RuntimeException(sprintf('The repository "%s" is not available.', $serviceId));
        }

        return $repository;
    }

    private function ensureSurchargeTypeTable(): void
    {
        $connection = $this->getConnection();

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `wsc_surcharge_type` (
                `id`                    BINARY(16)      NOT NULL,
                `tag_name`              VARCHAR(255)    NOT NULL,
                `enabled`               TINYINT(1)      NOT NULL DEFAULT 1,
                `apply_once_per_cart`   TINYINT(1)      NOT NULL DEFAULT 0,
                `small_quantity_amount` DOUBLE          NOT NULL DEFAULT 0,
                `large_quantity_amount` DOUBLE          NOT NULL DEFAULT 0,
                `admin_note`            LONGTEXT        NULL,
                `tax_id`                BINARY(16)      NULL,
                `icon_media_id`         BINARY(16)      NULL,
                `created_at`            DATETIME(3)     NOT NULL,
                `updated_at`            DATETIME(3)     NULL,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk.wsc_surcharge_type.tax_id`
                    FOREIGN KEY (`tax_id`) REFERENCES `tax`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk.wsc_surcharge_type.icon_media_id`
                    FOREIGN KEY (`icon_media_id`) REFERENCES `media`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    private function ensureSurchargeTypeTranslationTable(): void
    {
        $connection = $this->getConnection();

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `wsc_surcharge_type_translation` (
                `wsc_surcharge_type_id` BINARY(16)      NOT NULL,
                `language_id`           BINARY(16)      NOT NULL,
                `name`                  VARCHAR(255)    NULL,
                `customer_description`  LONGTEXT        NULL,
                `created_at`            DATETIME(3)     NOT NULL,
                `updated_at`            DATETIME(3)     NULL,
                PRIMARY KEY (`wsc_surcharge_type_id`, `language_id`),
                CONSTRAINT `fk.wsc_sct.type_id`
                    FOREIGN KEY (`wsc_surcharge_type_id`) REFERENCES `wsc_surcharge_type`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.wsc_sct.language_id`
                    FOREIGN KEY (`language_id`) REFERENCES `language`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    /**
     * Migriert name und customer_description aus der Haupttabelle in die Übersetzungstabelle
     * (wird nur ausgeführt wenn die alten Spalten noch existieren).
     */
    private function migrateFieldsToTranslations(): void
    {
        $connection = $this->getConnection();

        $nameColumnExists = $this->columnExists($connection, 'wsc_surcharge_type', 'name');

        if (!$nameColumnExists) {
            return;
        }

        // Systemsprache ermitteln
        $systemLanguageId = $connection->fetchOne(
            'SELECT id FROM language WHERE id = UNHEX(REPLACE(?, \'-\', \'\'))',
            ['2fbb5fe2e29a4d70aa5854ce7ce3e20b']
        );

        if ($systemLanguageId === false) {
            $systemLanguageId = $connection->fetchOne('SELECT id FROM language ORDER BY created_at ASC LIMIT 1');
        }

        if ($systemLanguageId === false) {
            return;
        }

        // Bestehende Zeilen in Übersetzungstabelle migrieren (nur wenn noch nicht vorhanden)
        $connection->executeStatement('
            INSERT INTO `wsc_surcharge_type_translation`
                (`wsc_surcharge_type_id`, `language_id`, `name`, `customer_description`, `created_at`)
            SELECT
                `id`,
                :languageId,
                `name`,
                `customer_description`,
                NOW(3)
            FROM `wsc_surcharge_type`
            WHERE NOT EXISTS (
                SELECT 1 FROM `wsc_surcharge_type_translation`
                WHERE `wsc_surcharge_type_id` = `wsc_surcharge_type`.`id`
                  AND `language_id` = :languageId
            )
        ', ['languageId' => $systemLanguageId]);

        // Alte Spalten entfernen
        $connection->executeStatement('ALTER TABLE `wsc_surcharge_type` DROP COLUMN `name`');
        if ($this->columnExists($connection, 'wsc_surcharge_type', 'customer_description')) {
            $connection->executeStatement('ALTER TABLE `wsc_surcharge_type` DROP COLUMN `customer_description`');
        }
    }

    /**
     * Stellt sicher dass tax_id-Spalte bei bestehenden Installationen vorhanden ist.
     */
    private function ensureTaxIdColumn(): void
    {
        $connection = $this->getConnection();

        if ($this->columnExists($connection, 'wsc_surcharge_type', 'tax_id')) {
            return;
        }

        $connection->executeStatement('
            ALTER TABLE `wsc_surcharge_type`
                ADD COLUMN `tax_id` BINARY(16) NULL,
                ADD CONSTRAINT `fk.wsc_surcharge_type.tax_id`
                    FOREIGN KEY (`tax_id`) REFERENCES `tax`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
        ');
    }

    /**
     * Stellt sicher dass icon_media_id-Spalte bei bestehenden Installationen vorhanden ist.
     */
    private function ensureIconMediaIdColumn(): void
    {
        $connection = $this->getConnection();

        if ($this->columnExists($connection, 'wsc_surcharge_type', 'icon_media_id')) {
            return;
        }

        $connection->executeStatement('
            ALTER TABLE `wsc_surcharge_type`
                ADD COLUMN `icon_media_id` BINARY(16) NULL,
                ADD CONSTRAINT `fk.wsc_surcharge_type.icon_media_id`
                    FOREIGN KEY (`icon_media_id`) REFERENCES `media`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
        ');
    }

    private function columnExists(Connection $connection, string $table, string $column): bool
    {
        $result = $connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return (int) $result > 0;
    }

    private function dropPluginTables(): void
    {
        $connection = $this->getConnection();

        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_surcharge_type_translation`;');
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_surcharge_type`;');
    }
}
