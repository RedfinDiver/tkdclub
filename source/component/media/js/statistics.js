/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2018 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// Namespace
Tkdclub = {};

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

    return dark ? { text: '#dee2e6', line: '#495057' } : { text: '#333333', line: '#dddddd' };
}

// All charts by the id of their container
Tkdclub.charts = {};

/**
 * Draws a chart and replaces an existing one. The size is adjusted by Chart.js, even when the tab was hidden.
 *
 * @param  id       the id of the container
 * @param  type     pie, bar or line
 * @param  title    the title above the chart
 * @param  data     labels and datasets, see https://www.chartjs.org/docs/latest/
 * @param  options  additional options for this chart
 */
Tkdclub.drawChart = function (id, type, title, data, options = {}) {
    var container = document.getElementById(id);
    var colors = Tkdclub.getChartColors();

    if (Tkdclub.charts[id]) {
        Tkdclub.charts[id].destroy();
    }

    var canvas = document.createElement('canvas');
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', title);
    container.replaceChildren(canvas);

    // Use the font of the template
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 14;

    var config = {
        type: type,
        data: data,
        options: {
            animation: false,
            maintainAspectRatio: false,
            color: colors.text,
            locale: document.documentElement.lang || undefined,
            plugins: {
                title: { display: true, text: title, align: 'start', color: colors.text, font: { size: 16 } },
                legend: { align: 'start', labels: { color: colors.text } }
            }
        }
    };

    if (type === 'pie') {
        Tkdclub.setPieOptions(config.options, container);
    } else {
        // Long labels would be cut off on small screens, so they are vertical there
        var getRotation = function (context) {
            return options.rotation && context.chart.width < 500 ? 90 : options.rotation || 0;
        };

        config.options.plugins.legend.display = data.datasets.length > 1;

        // Show all parts of a stacked bar and their sum in the tooltip
        if (options.stacked) {
            config.options.interaction = { mode: 'index' };
            config.options.plugins.tooltip = {
                filter: function (item) { return item.raw > 0; },
                callbacks: {
                    footer: function (items) {
                        var sum = items.reduce(function (a, item) { return a + item.raw; }, 0);
                        return Joomla.Text._('COM_TKDCLUB_STATISTIC_ALL') + ': ' + sum.toLocaleString(config.options.locale);
                    }
                }
            };
        }

        config.options.scales = {
            x: {
                stacked: !!options.stacked,
                grid: { display: false },
                border: { color: colors.text },
                ticks: { color: colors.text, autoSkip: false, minRotation: getRotation, maxRotation: 90 }
            },
            y: {
                stacked: !!options.stacked,
                beginAtZero: true,
                grid: { color: colors.line },
                border: { display: false },
                ticks: { color: colors.text }
            }
        };
    }

    Tkdclub.charts[id] = new Chart(canvas, config);

    // The numbers in the legend are only painted, make them available for screen readers too
    if (type === 'pie') {
        var items = Tkdclub.charts[id].legend.legendItems.map(function (item) { return item.text; });
        canvas.setAttribute('aria-label', title + ': ' + items.join(', '));
    }
}

/**
 * Adds the options for pie charts: the number and the share of every slice are shown in the legend and in the tooltip
 */
Tkdclub.setPieOptions = function (options, container) {
    var getNumbers = function (chart, index) {
        var values = chart.data.datasets[0].data;
        var sum = values.reduce(function (a, b) { return a + b; }, 0);

        var share = (sum ? values[index] / sum : 0)
            .toLocaleString(options.locale, { style: 'percent', minimumFractionDigits: 1, maximumFractionDigits: 1 });

        return values[index].toLocaleString(options.locale) + ' / ' + share;
    };

    // There is no space beside the pie on small screens
    var getPosition = function (width) {
        return width < 600 ? 'top' : 'right';
    };

    options.borderWidth = 0;
    options.plugins.legend.position = getPosition(container.clientWidth);
    options.plugins.legend.labels.generateLabels = function (chart) {
        return Chart.overrides.pie.plugins.legend.labels.generateLabels(chart).map(function (item) {
            item.text += ' (' + getNumbers(chart, item.index) + ')';
            return item;
        });
    };
    options.plugins.tooltip = {
        callbacks: {
            label: function (context) {
                return ' ' + getNumbers(context.chart, context.dataIndex);
            }
        }
    };
    options.onResize = function (chart, size) {
        chart.options.plugins.legend.position = getPosition(size.width);
    };
}

/**
 * Draws the charts and draws them again when the template switches between light and dark mode
 */
Tkdclub.showCharts = function (draw) {
    draw();

    new MutationObserver(draw)
        .observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme', 'data-color-scheme'] });
}

/**
 * Displays the Membercharts
 */
Tkdclub.displayMembercharts = function () {

    var memberdiv = document.querySelector('#memberdata');
    var loader = document.querySelector('#memberdata-loader');

    if (Tkdclub.memberdata) {
        Tkdclub.showCharts(Tkdclub.drawMembercharts);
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
        Tkdclub.showCharts(Tkdclub.drawTrainingcharts);
        Tkdclub.writeTrainings();
        Tkdclub.initTrainerTypesButton();
        Tkdclub.initChartYears();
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
 * Writes data to DOM
 */
window.onload = function () {
    // Get all the data and store it in globale variable
    Tkdclub.getData('members', 'getmemberdata', 'memberdata');
    Tkdclub.getData('trainings', 'gettrainerdata', 'trainerdata');
    Tkdclub.getData('trainings', 'gettrainingsdata', 'trainingsdata');

    Tkdclub.displayMembercharts();
    Tkdclub.displayTrainingscharts();
}




