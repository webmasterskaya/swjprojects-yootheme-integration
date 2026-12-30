<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CategoryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomCategoriesQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomCategoryQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomDocumentsQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomProjectQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomProjectsQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomVersionsQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\DirectoryQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\DocumentationQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\DocumentQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\DocumentType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectImageType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectsQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectUrlsType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\UserKeysQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionChangelogType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionsQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionType;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

use YOOtheme\Builder\Source;

class LoadSourceTypes
{
    /**
     * @param Source $source
     *
     * @throws \Exception
     *
     * @noinspection PhpMissingParamTypeInspection
     */
    public static function handle($source): void
    {
        $source->objectType('SWJDirectory', self::fields('SWJProjects - Directory', [
            'title' => 'Title', 'link' => 'Link', 'message' => 'Message',
        ]));
        $source->objectType('SWJMaintainer', self::fields('SWJProjects - Maintainer', [
            'id' => 'ID', 'title' => 'Title', 'alias' => 'Alias', 'image' => 'Image',
            'website' => 'Website', 'total' => 'Projects', 'link' => 'Profile link', 'projects_link' => 'Projects link',
            'link_title' => 'Profile menu title', 'projects_link_title' => 'Projects menu title',
        ]));
        $source->objectType('SWJExtensionType', self::fields('SWJProjects - Extension Types', [
            'title' => 'Title', 'type' => 'Type', 'total' => 'Projects', 'link' => 'Link',
        ]));
        $source->objectType('SWJKeysPage', self::fields('SWJProjects - Keys Page', [
            'title' => 'Title', 'message' => 'Message', 'login' => 'Login', 'link' => 'Link',
        ]));
        $source->objectType('SWJUserKey', self::fields('SWJProjects - User Keys', [
            'masked' => 'Masked key', 'domain' => 'Domain', 'status' => 'Status',
            'date_start' => 'Start date', 'date_end' => 'End date', 'remaining' => 'Downloads remaining',
            'details' => 'Details and actions',
        ]));
        $source->queryType([DirectoryQueryType::class, 'config']);
        $source->queryType([UserKeysQueryType::class, 'config']);

        $source->objectType('Project', ProjectType::config());
        $source->objectType('ProjectUrls', ProjectUrlsType::config());
        $source->objectType('ProjectImage', ProjectImageType::config());
        $source->objectType('ProjectCategory', CategoryType::config());
        $source->objectType('ProjectVersion', VersionType::config());
        $source->objectType('VersionChangelog', VersionChangelogType::config());
        $source->objectType('ProjectDocument', DocumentType::config());

        $source->queryType([ProjectQueryType::class, 'config']);
        $source->queryType([ProjectsQueryType::class, 'config']);
        $source->queryType([VersionQueryType::class, 'config']);
        $source->queryType([VersionsQueryType::class, 'config']);
        $source->queryType([DocumentQueryType::class, 'config']);
        $source->queryType([DocumentationQueryType::class, 'config']);

        $source->queryType([CustomProjectQueryType::class, 'config']);
        $source->queryType([CustomProjectsQueryType::class, 'config']);
        $source->queryType([CustomCategoryQueryType::class, 'config']);
        $source->queryType([CustomCategoriesQueryType::class, 'config']);
        $source->queryType([CustomVersionsQueryType::class, 'config']);
        $source->queryType([CustomDocumentsQueryType::class, 'config']);
    }

    private static function fields(string $label, array $names): array
    {
        $fields = [];
        foreach ($names as $key => $name) {
            $fields[$key] = [
                'type' => in_array($key, ['total', 'remaining'], true) ? 'Int' : 'String',
                'metadata' => ['label' => trans($name)],
            ];
        }

        return ['fields' => $fields, 'metadata' => ['type' => true, 'label' => trans($label)]];
    }
}
