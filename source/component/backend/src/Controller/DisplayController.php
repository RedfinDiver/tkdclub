<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2021 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Redfindiver\Component\Tkdclub\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Tkdclub master display controller administrator.
 *
 * @since  3.0
 */
class DisplayController extends BaseController
{
	/**
	 * The default view.
	 *
	 * @var    string
	 * @since  1.6
	 */
	protected $default_view = 'members';

	/**
	 * Views with an edit form and the list view to return to
	 *
	 * @var    array
	 */
	private const EDIT_VIEWS = [
		'member'      => 'members',
		'training'    => 'trainings',
		'medal'       => 'medals',
		'promotion'   => 'promotions',
		'candidate'   => 'candidates',
		'event'       => 'events',
		'participant' => 'participants',
		'subscriber'  => 'subscribers',
	];

	/**
	 * Method to display a view.
	 *
	 * @param   boolean  $cachable   If true, the view output will be cached
	 * @param   array    $urlparams  An array of safe URL parameters and their variable types, for valid values see {@link \JFilterInput::clean()}.
	 *
	 * @return  BaseController|bool  This object to support chaining.
	 *
	 * @since   1.5
	 */
	public function display($cachable = false, $urlparams = array())
	{
		$view = strtolower($this->input->get('view', $this->default_view));
		$id   = $this->input->getInt('id');

		// Edit forms may only be opened by the edit task, because this task checks the permissions.
		// The layout is not checked, there are several ways to write it and these views only have the edit layout.
		if (isset(self::EDIT_VIEWS[$view]) && !$this->checkEditId('com_tkdclub.edit.' . $view, $id)) {

			// Somehow the person just went to the form - we don't allow that.
			$this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
			$this->setRedirect(Route::_('index.php?option=com_tkdclub&view=' . self::EDIT_VIEWS[$view], false));

			return false;
		}

		// PHP discards all data of a form that is larger than post_max_size. Even the task is lost, so we end up here.
		if (\in_array($view, ['email', 'member']) && empty($_POST) && $this->input->server->getInt('CONTENT_LENGTH') > 0) {
			$max_size = HTMLHelper::_('number.bytes', ini_get('post_max_size'));
			$this->app->enqueueMessage(Text::sprintf('COM_TKDCLUB_' . strtoupper($view) . '_REQUEST_TOO_LARGE', $max_size), 'error');
		}

		parent::display();
	}
}