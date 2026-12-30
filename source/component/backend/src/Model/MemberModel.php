<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2021 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Redfindiver\Component\Tkdclub\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\Exception\FilesystemException;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Database\ParameterType;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Component\ComponentHelper;

/**
 * Model-class for edit view member.
 *
 */
class MemberModel extends AdminModel
{
    /**
     * Content of the .htaccess file which blocks any direct access to the attachments
     */
    private const HTACCESS = <<<'HTACCESS'
        # Block direct access to all files, works for Apache 2.4 and 2.2
        <IfModule mod_authz_core.c>
            Require all denied
        </IfModule>
        <IfModule !mod_authz_core.c>
            Order deny,allow
            Deny from all
        </IfModule>

        HTACCESS;

    /**
     * Content used up to version 5.0.6, it did not block filenames without a dot
     */
    private const HTACCESS_OLD = "<Files '*.*'>\nDeny from all\n</Files>";

    /**
	 * Method to get a table object, load it if necessary.
	 *
	 * @param   string  $name     The table name. Optional.
	 * @param   string  $prefix   The class prefix. Optional.
	 * @param   array   $options  Configuration array for model. Optional.
	 *
	 * @return  Table  A Table object
	 *
	 * @since   3.0
	 * @throws  \Exception
	 */
    public function getTable($type = 'Members', $prefix = 'Administrator', $config = array())
    {
        return parent::getTable($type, $prefix, $config);
    }

    /**
	 * Method to get the record form.
	 *
	 * @param   array    $data      Data for the form.
	 * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return  Form|boolean  A Form object on success, false on failure
	 *
	 * @since   1.6
	 */
    public function getForm($data = array(), $loadData = true)
    {   
        $options = array('control' => 'jform', 'load_data' => $loadData);
        $form = $this->loadForm('tkdclub', 'member',  $options);

        if (empty($form))
        {
            return false;
        }

        // Show the default salaries from the configuration, they are used as long as the fields are empty
        $params = ComponentHelper::getParams('com_tkdclub');

        foreach (array('trainer_salary' => 'training_salary', 'assistent_salary' => 'assistent_salary') as $field => $param)
        {
            $default = number_format((float) $params->get($param, 0), 2, ',', '');
            $form->setFieldAttribute($field, 'hint', Text::sprintf('COM_TKDCLUB_MEMBER_SALARY_DEFAULT', $default, $params->get('currency', '€')));
        }
        
        return $form;
    }

    /**
	 * Method to get the data that should be injected in the form.
	 *
	 * @return  mixed  The data for the form.
	 *
	 * @since   1.6
	 */
    protected function loadFormData()
    {
        $app =  Factory::getApplication();
        $data = $app->getUserState('com_tkdclub.edit.member.data', array());

        // After a failed validation the session holds the user input as an array
        if (!empty($data)) {
            return $data;
        }

        $data = $this->getItem();

        $data->lastpromotion == '0000-00-00' ? $data->lastpromotion = '' : '';
        $data->leave == '0000-00-00' ? $data->leave = '' : '';
        $data->memberpass == 0 ? $data->memberpass = '' : '';

        return $data;
    }

    /**
     * Get the members which are still part of trainings, promotions or medals
     *
     * Without the member these records would point to nobody
     *
     * @param   array  $pks  Ids of the members
     *
     * @return  array  Names of the members with the number of their records
     */
    private function getUsedMembers($pks)
    {
        $db = Factory::getDbo();
        $tables = array(
            'COM_TKDCLUB_MEMBER_USED_TRAININGS'  => array('#__tkdclub_trainings', array('trainer', 'assist1', 'assist2', 'assist3')),
            'COM_TKDCLUB_MEMBER_USED_CANDIDATES' => array('#__tkdclub_candidates', array('id_candidate')),
            'COM_TKDCLUB_MEMBER_USED_MEDALS'     => array('#__tkdclub_medals', array('winner_1', 'winner_2', 'winner_3')),
        );
        $used = array();

        foreach ($pks as $pk)
        {
            $counts = array();

            foreach ($tables as $text => list($table, $fields))
            {
                $query = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName($table))
                    ->where((int) $pk . ' IN (' . implode(', ', $db->quoteName($fields)) . ')');

                if ($count = (int) $db->setQuery($query)->loadResult())
                {
                    $counts[] = Text::sprintf($text, $count);
                }
            }

            $member = $this->getTable();

            if ($counts && $member->load((int) $pk))
            {
                $used[] = htmlspecialchars($member->firstname . ' ' . $member->lastname, ENT_QUOTES, 'UTF-8')
                    . ' (' . implode(', ', $counts) . ')';
            }
        }

        return $used;
    }

    /**
     * Method to delete one or more members together with their attached files
     *
     * @param   array    $pks  An array of record primary keys.
     *
     * @return  boolean  True if successful, false if an error occurs.
     */
    public function delete(&$pks)
    {
        $used = $this->getUsedMembers((array) $pks);

        if ($used)
        {
            $this->setError(Text::sprintf('COM_TKDCLUB_MEMBER_DELETE_IS_USED', implode('<br>', $used)));

            return false;
        }

        // The paths are only known as long as the members exist
        $files = array();

        foreach ((array) $pks as $pk)
        {
            $files[(int) $pk] = $this->getAttachments((int) $pk) ?: array();
        }

        $result = parent::delete($pks);
        $table  = $this->getTable();

        foreach ($files as $member_id => $attachments)
        {
            // Not every member may be deleted, keep the files of the others
            if ($table->load($member_id))
            {
                continue;
            }

            foreach ($attachments as $file_path => $file_name)
            {
                if (!is_file($file_path) || $this->isUsedByOthers($member_id, $file_path))
                {
                    continue;
                }

                if (!$this->deleteFile($file_path))
                {
                    $message = Text::sprintf('COM_TKDCLUB_MEMBER_FILE_LEFT_BEHIND', htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8'), $file_path);
                    Factory::getApplication()->enqueueMessage($message, 'warning');
                }
            }
        }

        return $result;
    }

    /**
	 * Method to upload a file to attachments folder
	 *
	 * @return  boolean    TRUE on success, FALSE on fail
	 */
    public function uploadFile()
    {
        $app = Factory::getApplication();
        $input = $app->input;
        $member_id = $input->getInt('id', 0);
        // Get the file unfiltered, it is checked below. Joomla 5 returns nothing for unsafe files.
        $file = $input->files->get('jform', array(), 'raw')['file'] ?? null;
        $possible_file_extensions =  ['pdf', 'png', 'jpg', 'jpeg'];
        $upload_path = ComponentHelper::getParams('com_tkdclub')->get('attachments_path', JPATH_ADMINISTRATOR . '/components/com_tkdclub/attachments/');

        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE)
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_NO_FILE'), 'error');
            return false;
        }

        // The file is larger than PHP allows, so there is no file on the server
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE]))
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_FILESZIZE'), 'error');
            return false;
        }

        // Just processing the file if there is no error with it
        if ($file['error'] !== UPLOAD_ERR_OK)
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_FAILED'), 'error');
            return false;
        }
        
        // Get the filename file-extension
        $filename = $file['name'];
        $filename_html = htmlspecialchars($filename, ENT_QUOTES, 'UTF-8');
        $ext = strtolower(File::getExt($filename));
        $file_size = $file['size'];
        
        // Only certain files are allowed, give error otherwise
        if (!in_array($ext, $possible_file_extensions))
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_ONLY_CERTAIN_EXT'), 'error');
            return false;
        }

        // Check for PHP code or a hidden PHP extension
        if (!InputFilter::isSafeFile($file))
        {
            $app->enqueueMessage(Text::sprintf('COM_TKDCLUB_MEMBER_FILEUPLOAD_UNSAFE', $filename_html), 'error');
            return false;
        }

        // Only files <500 kB are allowed
        if ($file_size > 500000)
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_FILESZIZE'), 'error');
            return false;
        }       

        // Check the upload path for .htaccess file, replace the old insecure one
        $upload_path = rtrim($upload_path, '/') . '/'; // make sure we have a trailing /
        $htaccess = $upload_path . '.htaccess';

        if (!is_file($htaccess) || trim(file_get_contents($htaccess)) === self::HTACCESS_OLD)
        {
            if (File::write($htaccess, self::HTACCESS))
            {
                $app->enqueueMessage(Text::sprintf('COM_TKDCLUB_MEMBER_FILEUPLOAD_HTACCESS', $upload_path) , 'info');
            } 
            else
            {   
                $app->enqueueMessage(Text::sprintf('COM_TKDCLUB_MEMBER_FILEUPLOAD_NO_HTACCESS', $upload_path) , 'error');
                return false;
            }
        }

        // The file exists and is checked, now it can be read
        $file_hash = hash_file('md5', $file['tmp_name']);
        $dest = $upload_path . $file_hash;

        // Check for already existing files with same hash, not likely but can be...
        in_array($file_hash, Folder::files($upload_path)) ? $file_existed = true : $file_existed = false;

        // Upload the file, create messages
        try
        {
            File::upload($file['tmp_name'], $dest);
        }
        catch (FilesystemException $e)
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_FAILED'), 'error');
            return false;
        }

        // Save filedata in database
        $this->setAttachments($member_id, $dest, $filename); 

        if ($file_existed == false)
        {
            $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILEUPLOAD_SUCCESS') . $filename_html, 'message');
            return true;
        }

        $app->enqueueMessage(Text::_('COM_TKDCLUB_MEMBER_FILE_OVERWRITE') . $filename_html, 'notice');
        
        return true;
    }
    
    /**
	 * Method to get the path and original filename for already existing files
     * stored in the database field attachments
     * 
     * @param   INT     $member_id      member id in database
     * 
	 * @return  mixed   FALSE  if there is no data
     *                  OBJECT json-object
	 */
    public function getAttachments($member_id)
    {   
        $db = Factory::getDbo();
        $query = $db->getQuery(true);
        $query->select($db->quoteName('attachments'))
                ->from($db->quoteName('#__tkdclub_members'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $member_id, ParameterType::INTEGER);
       
        $db->setQuery($query);

        $result = $db->loadResult();
        
        if ($result === null)
        {
            return false;
        }

        return json_decode($result, true);
    }

    /**
     * Method to get the original filename of an attachment, but only if the
     * given path is really stored as an attachment of the given member
     *
     * @param   INT      $member_id     member id in database
     * @param   STRING   $file_path     full file path to look for
     *
     * @return  mixed    STRING original filename
     *                   FALSE  if the path is not an attachment of this member
     */
    public function getAttachmentName($member_id, $file_path)
    {
        $attachments = $this->getAttachments($member_id);

        if (!is_array($attachments) || !array_key_exists($file_path, $attachments))
        {
            return false;
        }

        return $attachments[$file_path];
    }

    /**
	 * Method to set the attachments field in the database
     * 
     * @param   INT      $member_id     integer for member_id
     * @param   STRING   $file_path     full file path
     * @param   STRING   $file_name     original filename, if set to false, $file_path is deleted from field
     * 
	 * @return  mixed    TRUE if everything worked
     *                   FALSE if something went wrong
	 */
    public function setAttachments($member_id, $file_path, $file_name = false)
    {   
        // First get existing entries
        $attachments = $this->getAttachments($member_id);
   
        if (!$attachments)
        {
            $attachments = array();
        }
        
        if (!$file_name)
        {
            // No file_name means just remove invalid items from field
            unset($attachments[$file_path]);
        }
        else
        {
            // Add more data
            $attachments[$file_path] = $file_name;
        }

        if (empty($attachments))
        {
            $attachments = null;
        }
        else
        {
            $attachments = json_encode($attachments, JSON_UNESCAPED_SLASHES);
        }
  
        // Create the update object
        $update = new \stdClass;
        $update->id = $member_id;
        $update->attachments = $attachments;
       
        if (Factory::getDbo()->updateObject('#__tkdclub_members', $update, 'id', true))
        {
            return true;
        }

        return false;
    }
    
    /**
     * Method to check if a file is attached to another member, too
     *
     * The name on the server is the hash of the content, so the same file is
     * stored only once, no matter how many members it is attached to
     *
     * @param   INT      $member_id     id of the member to leave out
     * @param   STRING   $file_path     full file path
     *
     * @return  boolean  TRUE if at least one other member needs the file
     */
    public function isUsedByOthers($member_id, $file_path)
    {
        $search = '%' . basename($file_path) . '%';

        $db = Factory::getDbo();
        $query = $db->getQuery(true);
        $query->select($db->quoteName('attachments'))
                ->from($db->quoteName('#__tkdclub_members'))
                ->where($db->quoteName('id') . ' != :id')
                ->where($db->quoteName('attachments') . ' LIKE :search')
                ->bind(':id', $member_id, ParameterType::INTEGER)
                ->bind(':search', $search);

        foreach ($db->setQuery($query)->loadColumn() as $attachments)
        {
            // Compare the real paths, the same path can be written in different ways
            foreach (array_keys((array) json_decode($attachments, true)) as $other_path)
            {
                if (realpath($other_path) === realpath($file_path))
                {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Method to delete a file from file-system
     *
     * @return  mixed    FALSE if there is no data
     *                   ARRAY $attachments with data otherwise
     */
    public function deleteFile($file_path)
    {
        // Delete the file
        try
        {
            return File::delete($file_path);
        }
        catch (FilesystemException $e)
        {
            return false;
        }
    }

    /**
    * Method to send file to the browser
    *
    */   
    public function downloadFile($file_path, $file_name)
    {
        $mime = mime_content_type($file_path);

        // preparing headers
        header('Content-Type: ' . $mime); 
        header('Content-Disposition: inline; filename="'.$file_name.'"');
        
        // clean the buffer, we don't want Joomla-data in the stream
        ob_clean();
        flush();
        
        // readfile and exit
        readfile($file_path); 
        jexit();
    }

    /**
	 * Method to get all medals for a member
	 *
	 * @return  object  medals for the member
     *
	 */
    public function getMedals()
    {
        $id_win = Factory::getApplication()->input->getInt('member_id');

        $db = Factory::getDbo();
        $query = $db->getQuery(true);

        $query->select('*')
                ->from('#__tkdclub_medals')
                ->where($db->quoteName('winner_1') . ' = :winner_1', 'OR')
                ->where($db->quoteName('winner_2') . ' = :winner_2', 'OR')
                ->where($db->quoteName('winner_3') . ' = :winner_3', 'OR')
                ->bind([':winner_1', ':winner_2', ':winner_3'], $id_win, ParameterType::INTEGER)
                ->order('date DESC');

        $db->setQuery($query);

        return $db->loadObjectList();
    }

    /**
	 * Method to get trainingsdata for a member
	 *
	 * @return  array  trainingsdata for the given member
     *
	 */
    public function getTrainings($member_id = 0)
    {
        if ($member_id == 0) {

            $member_id = Factory::getApplication()->input->getInt('id');
        }

        $json_member_id = json_encode([strval($member_id)]);
        
        $trainings = [];

        $db = Factory::getDbo();

        // all trainings
        $query = $db->getQuery(true);
        $query->select('COUNT(*)')->from($db->quoteName('#__tkdclub_trainings'))
                ->where('JSON_CONTAINS('. $db->quoteName('participant_ids') . ', ' . ':member_id' . ')')
                ->bind([':member_id'], $json_member_id, ParameterType::STRING);
        $db->setQuery($query);
        $trainings['all'] = $db->loadResult();

        // getting lastpromotion date
        $query = $db->getQuery(true);
        $query->select($db->quoteName('lastpromotion'))->from($db->quoteName('#__tkdclub_members'))
                    ->where($db->quoteName('id') . ' = ' . ':id')
                    ->bind(':id', $member_id, ParameterType::INTEGER);
        $db->setQuery($query);
        $lastpromotion = $db->loadResult();

        // if there is no promotion date, all trainings count for the next promotion
        if($lastpromotion == '0000-00-00') {

            $trainings['sLastPromotion'] = $trainings['all'];

            return $trainings;
        }

        // getting trainings since last promotion
        $query = $db->getQuery(true);
        $query->select('COUNT(*)')->from($db->quoteName('#__tkdclub_trainings'))
                ->where('JSON_CONTAINS('. $db->quoteName('participant_ids') . ', ' . ':id' . ')')
                ->where($db->quoteName('date') . ' > ' . $db->quote($lastpromotion))
                ->bind([':id'], $json_member_id, ParameterType::STRING);
        $db->setQuery($query);
        $trainings['sLastPromotion'] = $db->loadResult();

        return $trainings;
    }


    /**
     * Method to validate the form data.
     *
     * @param   Form    $form   The form to validate against.
     * @param   array   $data   The data to validate.
     * @param   string  $group  The name of the field group to validate.
     *
     * @return  array|boolean  Array of filtered data if valid, false otherwise.
     *
     * @see     FormRule
     * @see     InputFilter
     * @since   1.6
     */
    public function validate($form, $data, $group = null)
    {
        $validData = parent::validate($form, $data, $group = null);

        // Validation failed: pass on false, otherwise the data would be saved anyway
        if ($validData === false) {
            return false;
        }

        // Salaries are optional, comma and point are allowed as decimal separator
        foreach (array('trainer_salary', 'assistent_salary') as $field)
        {
            if (!isset($validData[$field])) {
                continue;
            }

            $validData[$field] = str_replace(',', '.', trim($validData[$field]));

            if ($validData[$field] !== '' && !preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $validData[$field]))
            {
                $this->setError(Text::sprintf('COM_TKDCLUB_MEMBER_SALARY_INVALID', Text::_($form->getFieldAttribute($field, 'label'))));

                return false;
            }
        }

        // check for no data for functions and licenses fields
        if (!isset($validData['functions'])) {
            $validData['functions'] = "";
        }

        if (!isset($validData['licenses'])) {
            $validData['licenses'] = "";
        }

        return $validData;
    }


}
