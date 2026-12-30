<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CategoriesHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\MaintainersHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

use Joomla\Registry\Registry;

class ProjectType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'title' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Title'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'introtext' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Introtext'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'fulltext' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Fulltext'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'link' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Link'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveLink',
                    ],
                ],
                'download' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Download Link'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveDownload',
                    ],
                ],
                'documentation' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Documentation Link'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveDocumentation',
                    ],
                ],
                'versions_link' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Versions Link'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveVersionsLink',
                    ],
                ],
                'version' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Latest Version'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveVersion',
                    ],
                ],
                'version_link' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Latest Version Link'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveVersionLink',
                    ],
                ],
                'icon' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Icon'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveIcon',
                    ],
                ],
                'cover' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Cover'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveCover',
                    ],
                ],
                'gallery' => [
                    'type' => ['listOf' => 'ProjectImage'],
                    'metadata' => [
                        'label' => trans('Gallery'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveGallery',
                    ],
                ],
                'payment_link' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Payment Link'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolvePaymentLink',
                    ],
                ],
                'payment_price' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Price'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolvePaymentPrice',
                    ],
                ],
                'joomla_type_label' => [
                    'type' => 'String',
                    'metadata' => ['label' => trans('Extension type label')],
                    'extensions' => ['call' => self::class.'::resolveJoomlaTypeLabel'],
                ],
                'joomla_type' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Joomla Extension Type'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveJoomlaType',
                    ],
                ],
                'urls' => [
                    'type' => 'ProjectUrls',
                    'metadata' => [
                        'label' => trans('URLs'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveUrls',
                    ],
                ],
                'maintainer' => [
                    'type' => 'SWJMaintainer',
                    'metadata' => ['label' => trans('Maintainer')],
                    'extensions' => ['call' => __CLASS__.'::resolveMaintainer'],
                ],
                'category' => [
                    'type' => 'ProjectCategory',
                    'metadata' => [
                        'label' => trans('Category'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveCategory',
                    ],
                ],
                'categories' => [
                    'type' => ['listOf' => 'ProjectCategory'],
                    'metadata' => [
                        'label' => trans('Categories'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveCategories',
                    ],
                ],
                'downloads' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Downloads'),
                    ],
                ],
                'download_type' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Download Type'),
                    ],
                ],
                'language' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Language'),
                    ],
                ],
                'hits' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Hits'),
                    ],
                ],
                'slug' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Slug'),
                    ],
                ],
                'id' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('ID'),
                    ],
                ],
                'alias' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Alias'),
                    ],
                ],
                'element' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Element'),
                    ],
                ],
            ],

            'metadata' => [
                'type' => true,
                'label' => trans('SWJProjects - Project'),
            ],
        ];
    }

    public static function resolveMaintainer($item): ?object
    {
        $profile = MaintainersHelper::find((string) ($item->maintainer_id ?? 0));

        return $profile ? MaintainersHelper::withLinks($profile, []) : null;
    }

    public static function resolveLink($item)
    {
        return $item->link ?? null;
    }

    public static function resolveDownload($item)
    {
        return $item->download ?? null;
    }

    public static function resolveDocumentation($item)
    {
        return self::resolveUrls($item)->documentation ?? (!empty($item->documentation) ? $item->documentation : null);
    }

    public static function resolveVersionsLink($item)
    {
        return !empty($item->versions) ? $item->versions : null;
    }

    public static function resolveVersion($item)
    {
        return $item->version->version ?? null;
    }

    public static function resolveVersionLink($item)
    {
        return $item->version->link ?? null;
    }

    public static function resolveIcon($item)
    {
        return ($item->images instanceof Registry) ? ($item->images->get('icon') ?: null) : null;
    }

    public static function resolveCover($item)
    {
        return ($item->images instanceof Registry) ? ($item->images->get('cover') ?: null) : null;
    }

    public static function resolveGallery($item)
    {
        return ProjectsHelper::gallery($item);
    }

    public static function resolvePaymentLink($item)
    {
        return ($item->payment instanceof Registry) ? $item->payment->get('link') : null;
    }

    public static function resolvePaymentPrice($item)
    {
        return ($item->payment instanceof Registry) ? $item->payment->get('price') : null;
    }

    public static function resolveJoomlaTypeLabel($item): ?string
    {
        $type = self::resolveJoomlaType($item);

        return $type ? ProjectFilters::label($type) : null;
    }

    public static function resolveJoomlaType($item)
    {
        return ($item->joomla instanceof Registry) ? $item->joomla->get('type') : null;
    }

    public static function resolveUrls($item)
    {
        $urls = $item->urls ?? [];

        if ($urls instanceof Registry) {
            $urls = $urls->toArray();
        }

        // SWJProjects 2.7 normalizes links to rows. Older models use a map.
        $links = [];
        foreach ((array) $urls as $key => $link) {
            if (is_array($link) && !empty($link['type']) && !empty($link['value'])) {
                $links[$link['type']] ??= $link['value'];
            } elseif (is_string($key) && is_string($link) && $link !== '') {
                $links[$key] = $link;
            }
        }

        return $links ? (object) $links : null;
    }

    public static function resolveCategory($item)
    {
        return CategoriesHelper::get((int) $item->catid);
    }

    public static function resolveCategories($item)
    {
        $ids = [(int) $item->catid];

        foreach (explode(',', (string) ($item->additional_categories ?? '')) as $id) {
            $ids[] = (int) $id;
        }

        $categories = [];

        foreach (array_unique(array_filter($ids)) as $id) {
            if ($category = CategoriesHelper::get((int) $id)) {
                $categories[] = $category;
            }
        }

        usort($categories, static fn ($a, $b) => $a->lft <=> $b->lft);

        return $categories;
    }
}
