/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2018 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// Namespace
Tkdclub = {};

// Load google charts
google.charts.load("current", { "packages": ["corechart"] });

// Function to get all data with AJAX syncro call
Tkdclub.getData = function (controller, task, varname = controller) {
    var url = 'index.php?option=com_tkdclub&task='
        + controller + '.' + task
        + '&' + Joomla.optionsStorage['csrf.token'] + '=1';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', url, false);

    xhr.send(null);
    if (xhr.status === 200) {
        var data = JSON.parse(xhr.responseText);
        Object.defineProperty(Tkdclub, varname, { value: data });
    }
}

/**
 * Returns the colors for texts and lines, matching the light or dark mode of the template
 */
Tkdclub.getChartColors = function () {
    // A bright text color means that the background is dark
    var rgb = getComputedStyle(document.body).color.match(/[\d.]+/g).map(Number);
    var dark = (rgb[0] + rgb[1] + rgb[2]) / 3 > 127;

    return dark ? { text: '#dee2e6', line: '#5c636a', minorLine: '#343a40' }
                : { text: '#333333', line: '#cccccc', minorLine: '#ebebeb' };
}

/**
 * Draws the charts of a container as soon as it is visible, charts can't be drawn properly in a hidden tab.
 *
 * They are drawn again when the available width changes, e.g. by resizing the window, toggling the sidebar
 * or coming back from another tab, and when the template switches between light and dark mode.
 */
Tkdclub.observeCharts = function (id, draw) {
    var container = document.getElementById(id);
    var width = container.offsetWidth;
    var timer;

    if (width > 0) {
        draw();
    }

    new ResizeObserver(function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            // The width is 0 as long as the tab is hidden
            if (container.offsetWidth > 0 && container.offsetWidth !== width) {
                width = container.offsetWidth;
                draw();
            }
        }, 150);
    }).observe(container);

    new MutationObserver(function () {
        // Charts in a hidden tab are drawn when the tab is shown again
        container.offsetWidth > 0 ? draw() : width = 0;
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme', 'data-color-scheme'] });
}

/**
 * Displays the Membercharts
 */
Tkdclub.displayMembercharts = function () {

    var memberdiv = document.querySelector('#memberdata');
    var loader = document.querySelector('#memberdata-loader');

    if (Tkdclub.memberdata) {
        google.charts.setOnLoadCallback(function () {
            Tkdclub.observeCharts('memberdata', Tkdclub.drawMembercharts);
        });
        Tkdclub.writeMembers();
    } else {
        while (memberdiv.firstChild) {
            memberdiv.removeChild(memberdiv.firstChild);
        }
        memberdiv.innerHTML = '<div class="alert alert-no-items">' + Joomla.JText._('JGLOBAL_NO_MATCHING_RESULTS') + '</div>';
    }

    loader.classList.remove('tkdclub-loader');
    memberdiv.classList.remove('hidden');
}

/**
 * Displays the trainingsdata
 */
Tkdclub.displayTrainingscharts = function () {

    var trainingsdiv = document.querySelector('#trainingsdata');
    var loader = document.querySelector('#trainingsdata-loader');

    if (Tkdclub.trainingsdata) {
        google.charts.setOnLoadCallback(function () {
            Tkdclub.observeCharts('trainingsdata', Tkdclub.drawTrainingcharts);
        });
        Tkdclub.writeTrainings();
    } else {
        while (trainingsdiv.firstChild) {
            trainingsdiv.removeChild(trainingsdiv.firstChild);
        }
        trainingsdiv.innerHTML = '<div class="alert alert-no-items">' + Joomla.JText._('JGLOBAL_NO_MATCHING_RESULTS') + '</div>';
    }

    loader.classList.remove('tkdclub-loader');
    trainingsdiv.classList.remove('hidden');
}

/**
 * Displays the trainer-table
 */
Tkdclub.displayTrainertable = function () {
    Tkdclub.writeTrainerTable();
}

/**
 * Writes data to DOM
 */
window.onload = function () {
    // Get all the data and store it in globale variable
    Tkdclub.getData('members', 'getmemberdata', 'memberdata');
    Tkdclub.getData('trainings', 'gettrainerdata', 'trainerdata');
    Tkdclub.getData('trainings', 'gettrainingsdata', 'trainingsdata');

    Tkdclub.displayMembercharts();
    Tkdclub.displayTrainingscharts();
    Tkdclub.displayTrainertable();
}




