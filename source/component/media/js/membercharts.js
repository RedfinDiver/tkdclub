/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2018 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * MEMBERSTATE chart
 */
Tkdclub.drawStateChart = function () {
    var members = Tkdclub.memberdata;

    Tkdclub.drawChart('chart_state', 'pie', Joomla.Text._('COM_TKDCLUB_STATISTIC_STATE_ALL_MEMBERS_IN_DB'), {
        labels: [
            Joomla.Text._('COM_TKDCLUB_MEMBER_STATE_ACTIVE'),
            Joomla.Text._('COM_TKDCLUB_MEMBER_STATE_INACTIVE'),
            Joomla.Text._('COM_TKDCLUB_MEMBER_STATE_SUPPORTER')
        ],
        datasets: [{
            data: [members.active, members.inactive, members.support],
            backgroundColor: ['#3366CC', '#ec8f6e', '#F9A541'],
            offset: [0, 40, 0]
        }]
    });
}

/**
 * GENDER DISTRIBUTION chart
 */
Tkdclub.drawGenderChart = function () {
    var genders = Tkdclub.memberdata.genderdist;

    Tkdclub.drawChart('chart_genderdist', 'pie', Joomla.Text._('COM_TKDCLUB_STATISTIC_GENDER_DIST'), {
        labels: [Joomla.Text._('COM_TKDCLUB_MEMBER_SEX_FEMALE'), Joomla.Text._('COM_TKDCLUB_MEMBER_SEX_MALE')],
        datasets: [{ data: [genders.female, genders.male], backgroundColor: ['#ec8f6e', '#3366CC'] }]
    });
}

/**
 * AGE DISTRIBUTION chart
 */
Tkdclub.drawAgeChart = function () {
    var ages = Tkdclub.memberdata.agedist;

    // Only show age groups with members
    var groups = Object.keys(ages).filter(function (group) { return ages[group] > 0; });

    Tkdclub.drawChart('chart_agedist', 'bar', Joomla.Text._('COM_TKDCLUB_STATISTIC_AGE_DIST'), {
        labels: groups,
        datasets: [{
            label: Joomla.Text._('COM_TKDCLUB_SIDEBAR_MEMBERS'),
            data: groups.map(function (group) { return ages[group]; }),
            backgroundColor: '#3366CC'
        }]
    });
}

/**
 * Draws all member charts, they always fill the width of their container
 */
Tkdclub.drawMembercharts = function () {
    Tkdclub.drawStateChart();
    Tkdclub.drawGenderChart();
    Tkdclub.drawAgeChart();
}

/**
 * Writes the memberdata to DOM
 */
Tkdclub.writeMembers = function () {

    document.getElementById('tkdclub-members-allrows').textContent += ' ' + Tkdclub.memberdata.allrows;
    document.getElementById('tkdclub-members-average').textContent += ' ' + Tkdclub.memberdata.average_age;
    var oldest_text = ' ' + Tkdclub.memberdata.oldest.name + ' (' + Tkdclub.memberdata.oldest.age_y + ')';
    document.getElementById('tkdclub-members-oldest').textContent += oldest_text;
    var youngest_text = ' ' + Tkdclub.memberdata.youngest.name + ' (' + Tkdclub.memberdata.youngest.age_y + ')';
    document.getElementById('tkdclub-members-youngest').textContent += youngest_text;
}
