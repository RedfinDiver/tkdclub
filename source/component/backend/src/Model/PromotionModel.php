<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2021 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

 namespace Redfindiver\Component\Tkdclub\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

/**
 * Model-class for edit view 'exam'
 */
class PromotionModel extends AdminModel
{   
    protected $text_prefix = 'COM_TKDCLUB_PROMOTION';

    /**
     * Method to get a table object, load it if necessary.
     *
     * @param   string  $type     The table name. Optional.
     * @param   string  $prefix   The class prefix. Optional.
     * @param   array   $config  Configuration array for model. Optional.
     *
     * @return  JTable  A JTable object
     *
     * @since   1.0
     * @throws  Exception
     */
    public function getTable($type = 'Promotions', $prefix = 'Administrator', $config = array())
    {
        return parent::getTable($type, $prefix, $config);
    }

    /**
     * Method to delete one or more promotions
     *
     * Promotions with candidates are part of the history of the members, so nothing
     * is deleted if there is at least one of them in the selection
     *
     * @param   array    $pks  An array of record primary keys.
     *
     * @return  boolean  True if successful, false if an error occurs.
     */
    public function delete(&$pks)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true);
        $query->select($db->quoteName(['p.date', 'p.city']))
            ->select('COUNT(*) AS ' . $db->quoteName('candidates'))
            ->from($db->quoteName('#__tkdclub_promotions', 'p'))
            ->join('INNER', $db->quoteName('#__tkdclub_candidates', 'c') . ' ON c.id_promotion = p.id')
            ->whereIn($db->quoteName('p.id'), array_map('intval', (array) $pks))
            ->group($db->quoteName(['p.id', 'p.date', 'p.city']));

        $used = array();

        foreach ($db->setQuery($query)->loadObjectList() as $promotion)
        {
            $used[] = HTMLHelper::_('date', $promotion->date, Text::_('DATE_FORMAT_LC4')) . ' ('
                . htmlspecialchars($promotion->city, ENT_QUOTES, 'UTF-8') . ', '
                . Text::plural('COM_TKDCLUB_PROMOTION_N_CANDIDATES', $promotion->candidates) . ')';
        }

        if ($used)
        {
            $this->setError(Text::sprintf('COM_TKDCLUB_PROMOTION_DELETE_HAS_CANDIDATES', implode('<br>', $used)));

            return false;
        }

        return parent::delete($pks);
    }
        
    /**
	 * Method for getting the form from the model.
	 *
	 * @param   array    $data      Data for the form.
	 * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return  mixed  A JForm object on success, false on failure
	 *
	 */
    public function getForm($data = array(), $loadData = true)
    {   
        $options = array('control' => 'jform', 'load_data' => $loadData);
        $form = $this->loadForm('tkdclub', 'promotion',  $options);

        if (empty($form))
        {
            return false;
        }
        
        return $form;
    }

    /**
	 * Method to get the data that should be injected in the form.
	 *
	 * @return  array    The default data is an empty array.
	 *
	 * @since   1.0
	 */
    protected function loadFormData()
    {
        $app =  Factory::getApplication();
        $data = $app->getUserState('com_tkdclub.edit.promotion.data', array());

        if(empty($data))
        {
            $data = $this->getItem();
        }
        
        return $data;
    }   
}