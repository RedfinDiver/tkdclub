<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2024 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Redfindiver\Component\Tkdclub\Api\View\Medals;

use Joomla\CMS\MVC\View\JsonApiView as BaseApiView;

/**
 * The article view
 *
 * @since  4.0.0
 */
class JsonapiView extends BaseApiView
{
    /**
     * The fields to render item in the documents
     *
     * @var  array
     * @since  4.0.0
     */
    protected $fieldsToRenderItem = [
        'date',
        'winner_1',
        'winner_2',
        'winner_3',
        'placing',
        'championship',
        'type',
        'class'
    ];

    /**
     * The fields to render items in the documents
     *
     * @var  array
     * @since  4.0.0
     */
    protected $fieldsToRenderList = [
        'date',
        'winner_1',
        'winner_2',
        'winner_3',
        'placing',
        'championship',
        'type',
        'class'
    ];

    /**
     * Prepare the item before it is rendered
     *
     * @param   object  $item  The medal
     *
     * @return  object
     *
     * @since   6.0.1
     */
    protected function prepareItem($item)
    {
        // For a single medal the model collects the winners in one field for the form
        if (isset($item->winner_ids))
        {
            foreach (array(1, 2, 3) as $i)
            {
                $item->{'winner_' . $i} = $item->winner_ids[$i - 1] ?? null;
            }
        }

        return parent::prepareItem($item);
    }
}
