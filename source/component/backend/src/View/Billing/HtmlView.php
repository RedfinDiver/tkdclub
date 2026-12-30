<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2026 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Redfindiver\Component\Tkdclub\Administrator\View\Billing;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * View class for billing the trainings of the trainers
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The data of all trainers, false if there are no trainings
     *
     * @var  array|boolean
     */
    protected $trainerdata;

    /**
     * All types of trainings
     *
     * @var  array
     */
    protected $types;

    /**
     * The currency from the configuration
     *
     * @var  string
     */
    protected $currency;

    /**
     * Paying needs the permission to edit, see TrainingsController
     *
     * @var  boolean
     */
    protected $canPay;

    public function display($tpl = null)
    {
        $model = $this->getModel();

        $this->trainerdata = $model->getTrainerData();
        $this->types       = $model->training_types;
        $this->currency    = ComponentHelper::getParams('com_tkdclub')->get('currency', '€');
        $this->canPay      = (bool) ContentHelper::getActions('com_tkdclub')->get('core.edit');

        // Without all salaries the sums are not complete
        if ($this->trainerdata && !$model->getSalaryparams())
        {
            Factory::getApplication()->enqueueMessage(Text::_('COM_TKDCLUB_TRAINING_NO_SALARY_DEFINED'), 'warning');
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    public function addToolbar()
    {
        $clubname = ComponentHelper::getParams('com_tkdclub')->get('club_name', Text::_('COM_TKDCLUB'));
        ToolbarHelper::title($clubname . Text::_('COM_TKDCLUB_BILLING_ADMIN_VIEW'), 'tkdclub tkdclub-logo-v-sw');

        if (ContentHelper::getActions('com_tkdclub')->get('core.admin'))
        {
            ToolbarHelper::preferences('com_tkdclub');
        }

        $help_url  = 'https://tkdclub.readthedocs.io/{langcode}/latest/statistik.html';
        ToolbarHelper::help('', false, $help_url);
    }

    /**
     * Describes how many trainings were held as trainer and as assistent, e.g. "5 als Trainer, 2 als Assistent"
     *
     * @param   array   $numbers  Array with the keys trainer and assistent
     * @param   string  $sex      The sex of the trainer
     *
     * @return  string
     */
    protected function getRoles($numbers, $sex)
    {
        $suffix = $sex == 'male' ? '_MALE' : '_FEMALE';
        $roles  = array();

        foreach (array('trainer', 'assistent') as $role)
        {
            if ($numbers[$role] > 0)
            {
                $roles[] = $numbers[$role] . Text::_('COM_TKDCLUB_STATISTIC_AS_' . strtoupper($role) . $suffix);
            }
        }

        return implode(', ', $roles);
    }
}
