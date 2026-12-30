<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\Component\SWJProjects\Site\Model\ProjectsModel;

/** Extend the original query before counting/paging. The component still shapes every item. */
final class FilteredProjectsModel extends ProjectsModel
{
    protected $option = 'com_swjprojects';

    protected function getListQuery()
    {
        $query = parent::getListQuery();

        if ($id = $this->getState('swj.maintainer')) {
            $query->where('p.maintainer_id = '.(int) $id);
        }
        if ($ids = $this->getState('swj.project_ids')) {
            $query->whereIn('p.id', $ids);
        }

        return $query;
    }
}
