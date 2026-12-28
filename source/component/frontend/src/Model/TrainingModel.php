<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2018 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Redfindiver\Component\Tkdclub\Site\Model;

\defined('_JEXEC') or die;

class TrainingModel extends \Redfindiver\Component\Tkdclub\Administrator\Model\TrainingModel
{
    /**
     * Method to auto-populate the model state.
     *
     * @return  void
     */
    protected function populateState()
    {
        parent::populateState();

        // The frontend only adds new trainings, so ignore an id from the request
        $this->setState($this->getName() . '.id', 0);
    }
}