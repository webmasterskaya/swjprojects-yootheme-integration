<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Controller;

use Joomla\Component\SWJProjects\Administrator\Helper\TranslationHelper;
use Joomla\Database\DatabaseDriver;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CatalogQuery;
use YOOtheme\Http\Request;
use YOOtheme\Http\Response;

class SourceController
{
    /**
     * Resolve project titles for selected ids, or list projects for the item picker.
     *
     * @throws \Exception
     */
    public static function projects(
        Request $request,
        Response $response,
        DatabaseDriver $db,
    ): Response {
        $ids = $request->getQueryParam('ids');

        if (!empty($ids)) {
            return $response->withJson((object) static::getTitles($db, $ids));
        }

        return $response->withJson(['items' => static::getItems($request, $db)]);
    }

    /**
     * Id to title map for the select-item control, with the component's translate fallback.
     *
     * @throws \Exception
     */
    protected static function getTitles(DatabaseDriver $db, array|string $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', (array) $ids)));

        if (empty($ids)) {
            return [];
        }

        [$current, $default] = static::getLanguages();

        return $db->setQuery(
            CatalogQuery::projects($db)
                ->select([
                    'p.id AS id',
                    'COALESCE(NULLIF(t_p.title, ""), NULLIF(td_p.title, ""), p.element) AS title',
                ])
                ->leftJoin(
                    '#__swjprojects_translate_projects AS t_p',
                    't_p.id = p.id AND t_p.language = :current'
                )
                ->leftJoin(
                    '#__swjprojects_translate_projects AS td_p',
                    'td_p.id = p.id AND td_p.language = :default'
                )
                ->bind(':current', $current)
                ->bind(':default', $default)
                ->whereIn('p.id', $ids)
        )->loadAssocList('id', 'title');
    }

    /**
     * Paginated, searchable project list for the picker modal.
     *
     * @throws \Exception
     */
    protected static function getItems(Request $request, DatabaseDriver $db): array
    {
        $search = trim((string) $request->getQueryParam('search'));
        $limit = min(50, max(1, (int) $request->getQueryParam('limit', 20)));
        $offset = max(0, (int) $request->getQueryParam('offset'));

        [$current, $default] = static::getLanguages();

        $query = CatalogQuery::projects($db)
            ->select([
                'p.id AS id',
                'p.element AS element',
                'COALESCE(NULLIF(t_p.title, ""), NULLIF(td_p.title, ""), p.element) AS title',
            ])
            ->leftJoin(
                '#__swjprojects_translate_projects AS t_p',
                't_p.id = p.id AND t_p.language = :current'
            )
            ->leftJoin(
                '#__swjprojects_translate_projects AS td_p',
                'td_p.id = p.id AND td_p.language = :default'
            )
            ->bind(':current', $current)
            ->bind(':default', $default)
            ->order('p.ordering ASC, p.id ASC')
            ->setLimit($limit, $offset);

        if ($search !== '') {
            // Search an element name literally, including Joomla's underscore separators.
            $bind = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

            $query->where(
                "(t_p.title LIKE :search ESCAPE '!' OR td_p.title LIKE :search ESCAPE '!'"
                ." OR p.element LIKE :search ESCAPE '!' OR p.alias LIKE :search ESCAPE '!')"
            )->bind(':search', $bind);
        }

        return $db->setQuery($query)->loadAssocList();
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected static function getLanguages(): array
    {
        return [
            TranslationHelper::getCurrent() ?? TranslationHelper::getDefault(),
            (string) TranslationHelper::getDefault(),
        ];
    }
}
