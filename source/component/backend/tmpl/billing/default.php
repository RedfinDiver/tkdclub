<?php
/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2026 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/** @var \Redfindiver\Component\Tkdclub\Administrator\View\Billing\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useStyle('com_tkdclub.tkdclub-admin');

?>

<?php if (!$this->trainerdata) : ?>
    <div class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></div>
<?php else : ?>
    <div id="billing-table">
        <table class="table table-striped">
            <caption class="visually-hidden"><?php echo Text::_('COM_TKDCLUB_BILLING_TABLE_CAPTION'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_TKDCLUB_BILLING_TRAINER'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_TKDCLUB_TRAINING_NOT_PAID'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_TKDCLUB_SUM'); ?></th>
                    <?php if ($this->canPay) : ?>
                        <th scope="col"><span class="visually-hidden"><?php echo Text::_('COM_TKDCLUB_TRAINING_PAY'); ?></span></th>
                    <?php endif; ?>
                    <th scope="col"><?php echo Text::_('COM_TKDCLUB_SIDEBAR_TRAININGS'); ?></th>
                    <?php foreach ($this->types as $type) : ?>
                        <th scope="col"><?php echo $this->escape($type); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->trainerdata as $trainer) : ?>
                    <tr>
                        <th scope="row"><?php echo $this->escape($trainer->trainer_name); ?></th>
                        <td><strong><?php echo $trainer->sums['unpaid']; ?></strong></td>
                        <td class="text-nowrap">
                            <strong><?php echo number_format($trainer->sums['unpaid_sum'], 2, ',', ' ') . ' ' . $this->escape($this->currency); ?></strong>
                        </td>
                        <?php if ($this->canPay) : ?>
                            <td>
                                <?php if ($trainer->sums['unpaid'] > 0) : ?>
                                    <?php $url = 'index.php?option=com_tkdclub&task=trainings.paytrainings&view=billing&member_id=' . (int) $trainer->trainer_id
                                        . '&name=' . rawurlencode($trainer->trainer_name) . '&' . Session::getFormToken() . '=1'; ?>
                                    <a href="<?php echo Route::_($url); ?>" class="btn btn-success btn-sm text-nowrap"><?php echo Text::_('COM_TKDCLUB_TRAINING_PAY'); ?></a>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td>
                            <strong><?php echo $trainer->sums['trainings']; ?></strong>
                            <div class="small"><?php echo $this->getRoles($trainer->sums, $trainer->sex); ?></div>
                        </td>
                        <?php foreach ($this->types as $type) : ?>
                            <td>
                                <?php if (isset($trainer->sums['types'][$type])) : ?>
                                    <strong><?php echo $trainer->sums['types'][$type]['trainings']; ?></strong>
                                    <div class="small"><?php echo $this->getRoles($trainer->sums['types'][$type], $trainer->sex); ?></div>
                                <?php else : ?>
                                    0
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
