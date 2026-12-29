<?php
/**
* @package    Taekwondo Club
* @copyright  Copyright (C) 2017 Markus Moser. All rights reserved.
* @license    GNU General Public License version 2 or later; see LICENSE.txt
*/

namespace Redfindiver\Plugin\Content\GradeUpdate\Extension;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;

defined('_JEXEC') or die;

/**
 * Grade update plugin for com_tkdclub
 * 
 */
class GradeUpdate extends CMSPlugin
{
    use DatabaseAwareTrait;

    /**
     * Load the language file on instantiation.
     *
     * @var    boolean
     */
    protected $autoloadLanguage = true;

    /**
     * Changes the entries of grade and lastpromotion in the members-table after
     * publishing (means passing) the promotion-participation in the candidates-view.
     */
    public function onContentChangeState ($context, $pks, $value)
    {
       // First check if its the right context, otherwise exit the plugin
        if ($context != 'com_tkdclub.candidate' || $value != 1)
        {
            return;
        }
        
        foreach ($pks as $i => $pk)
        {
            $memberData = $this->getMemberData($pk);

            // the promotion does not exist anymore
            if (!$memberData)
            {
                $this->warn('PLG_CONTENT_GRADEUPDATE_NO_PROMOTION', (int) $pk);
                continue;
            }

            $this->setMemberData($memberData->id_candidate, $memberData->grade_achieve, $memberData->date);
        }
        
        return true;
    }
    
    /**
     * Gets the Data for the passed promotion: member_id, grade_achieve and date
     * 
     * @param   integer     $id_candidate
     * 
     * @return  object|null  null if the candidate or the promotion does not exist
     */
    protected function getMemberData($id_candidate)
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true);
        $query->select('a.id_candidate, a.grade_achieve, b.date')
              ->from($db->quoteName('#__tkdclub_candidates','a'))
              ->join('inner', '#__tkdclub_promotions AS b ON b.id = a.id_promotion')
              ->where('a.id =' . (int)$id_candidate);
        $memberData = $db->setQuery($query)->loadObject();
       
        return $memberData;
    }
    
    /**
     * Sets the new data in the members-table
     * 
     * @param   integer     $member_id
     * @param   string      $grade_achieve
     * @param   string      $date_exam
     * 
     * @return  boolean     True if the member was updated
     */
    protected function setMemberData($member_id, $grade_achieve, $date_exam)
    {
        $table = Factory::getApplication()
                    ->bootComponent('com_tkdclub')
                    ->getMVCFactory()
                    ->createTable('Members', 'Administrator');

        // without this check a new and empty member would be stored
        if (!$member_id || !$table->load($member_id))
        {
            $this->warn('PLG_CONTENT_GRADEUPDATE_NO_MEMBER', (int) $member_id);

            return false;
        }

        $name = htmlspecialchars($table->firstname . ' ' . $table->lastname, ENT_QUOTES, 'UTF-8');

        // dates are in the format YYYY-mm-dd, so they can be compared as strings
        $older   = (string) $table->lastpromotion > $date_exam;
        $sameDay = (string) $table->lastpromotion === $date_exam;
        $newRank = $this->getRank($grade_achieve);
        $oldRank = $this->getRank($table->grade);

        // never replace a newer promotion, on the same day (double promotion) the higher grade counts
        if ($older || ($sameDay && $newRank < $oldRank))
        {
            $this->warn('PLG_CONTENT_GRADEUPDATE_NOT_CHANGED', $name, htmlspecialchars($table->grade, ENT_QUOTES, 'UTF-8'));

            return false;
        }

        $table->lastpromotion = $date_exam;
        $table->grade = $grade_achieve;

        if (!$table->store())
        {
            $this->warn('PLG_CONTENT_GRADEUPDATE_NOT_SAVED', $name);

            return false;
        }

        return true;
    }

    /**
     * Makes grades comparable: 10. Kup = -10 ... 1. Kup = -1, 1. Dan = 1 ...
     *
     * @param   string  $grade  e.g. "8. Kup" or "1. Dan"
     *
     * @return  integer  the higher the number, the higher the grade
     */
    protected function getRank($grade)
    {
        if (!preg_match('/^\s*(\d+)\.?\s*(Kup|Dan)/i', (string) $grade, $match))
        {
            // no grade yet
            return -100;
        }

        return strtolower($match[2]) === 'dan' ? (int) $match[1] : -(int) $match[1];
    }

    /**
     * Shows a translated warning
     *
     * @param   string  $key   language key
     * @param   mixed   $args  values for the placeholders
     *
     * @return  void
     */
    protected function warn($key, ...$args)
    {
        $this->getApplication()->enqueueMessage(Text::sprintf($key, ...$args), 'warning');
    }
}
