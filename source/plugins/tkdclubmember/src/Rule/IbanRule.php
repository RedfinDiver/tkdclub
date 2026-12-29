<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2024 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Redfindiver\Plugin\User\Tkdclubmember\Rule;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

/**
 * Form rule to check an IBAN on the server
 *
 * @since  6.0.1
 */
class IbanRule extends FormRule
{
	/**
	 * Checks the structure and the check digits of an IBAN
	 *
	 * @param   \SimpleXMLElement  $element  The field element
	 * @param   mixed              $value    The value to check
	 * @param   string             $group    The field group
	 * @param   ?Registry          $input    The complete form data
	 * @param   ?Form              $form     The form object
	 *
	 * @return  boolean  True if the IBAN is valid
	 */
	public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
	{
		$iban = strtoupper(preg_replace('/\s+/u', '', (string) $value));

		// an empty field is handled by the required attribute
		if ($iban === '')
		{
			return true;
		}

		if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/D', $iban))
		{
			return false;
		}

		// country and check digits go to the end, letters become numbers (A = 10 ... Z = 35)
		$rearranged = substr($iban, 4) . substr($iban, 0, 4);
		$remainder  = 0;

		foreach (str_split($rearranged) as $char)
		{
			$number    = ctype_digit($char) ? $char : (string) (\ord($char) - 55);
			$remainder = (int) ($remainder . $number) % 97;
		}

		return $remainder === 1;
	}
}
