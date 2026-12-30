/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2018 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// define a bunch of colors for different training types
Tkdclub.colorsTypes = ["#ff6666", "#4d4dff", "#00cc00", "#ffff4d", "#cc00cc"];

/**
 * TRAININGS DISTRIBUTION chart
 */
Tkdclub.drawTrainingsDistChart = function () {
    var preparedData = [];
    var types = Tkdclub.trainingsdata.sums.types;
    for (var type in types) {

        preparedData.push([type, types[type]]);

    }
    var data = new google.visualization.arrayToDataTable(preparedData, true);

    var colors = Tkdclub.getChartColors();
    var options = {
        backgroundColor: 'transparent',
        title: Joomla.JText._('COM_TKDCLUB_STATISTIC_TRAINTYPES_DIST'),
        titleTextStyle: { fontSize: 16, color: colors.text },
        "colors": Tkdclub.colorsTypes,
        sliceVisibilityThreshold: 0,
        legend: { textStyle: { fontSize: 14, color: colors.text } },
        pieSliceBorderColor: 'transparent',
        chartArea: { width: '90%', height: '80%' }
    };

    var chart = new google.visualization.PieChart(document.getElementById("chart_trainingstypes"));
    chart.draw(data, options);
}

/**
 * TRAININGNUMBERS chart
 */
Tkdclub.drawTrainingYearsChart = function () {

    var data = new google.visualization.arrayToDataTable(Tkdclub.trainingsdata.TrainingYearsChart, false);

    var colors = Tkdclub.getChartColors();
    var options = {
        backgroundColor: 'transparent',
        title: Joomla.JText._('COM_TKDCLUB_STATISTIC_TRAININGS_PER_YEAR'),
        titleTextStyle: { fontSize: 16, color: colors.text },
        isStacked: true,
        "colors": Tkdclub.colorsTypes,
        legend: { position: 'top', maxLines: 3, textStyle: { fontSize: 14, color: colors.text } },
        chartArea: { left: 50, right: 20, top: 100, bottom: 40 },
        hAxis: { textStyle: { fontSize: 14, color: colors.text } },
        vAxis: {
            minValue: 0,
            textStyle: { fontSize: 14, color: colors.text },
            baselineColor: colors.text,
            gridlines: { color: colors.line },
            minorGridlines: { color: colors.minorLine }
        }
    };

    var chart = new google.visualization.ColumnChart(document.getElementById("chart_trainingyears"));
    chart.draw(data, options);
}

/**
 * PARTICIPANTS PER TRAINING/YEAR chart
 */
Tkdclub.drawParticipantsChart = function () {

    var data = new google.visualization.arrayToDataTable(Tkdclub.trainingsdata.ParticipantsYearChart, false);

    var colors = Tkdclub.getChartColors();
    var options = {
        backgroundColor: 'transparent',
        title: Joomla.JText._('COM_TKDCLUB_STATISTIC_AVERAGE_PARTICIPANTS'),
        titleTextStyle: { fontSize: 16, color: colors.text },
        "colors": Tkdclub.colorsTypes,
        legend: { position: 'top', maxLines: 3, textStyle: { fontSize: 14, color: colors.text } },
        chartArea: { left: 50, right: 20, top: 100, bottom: 40 },
        hAxis: { textStyle: { fontSize: 14, color: colors.text } },
        vAxis: {
            minValue: 0,
            textStyle: { fontSize: 14, color: colors.text },
            baselineColor: colors.text,
            gridlines: { color: colors.line },
            minorGridlines: { color: colors.minorLine }
        }
    };

    var chart = new google.visualization.LineChart(document.getElementById("chart_participants"));
    chart.draw(data, options);
}

/**
 * TRAININGS PER TRAINER chart, counts the trainings as trainer and as assistent
 */
Tkdclub.drawTrainersChart = function () {
    var data = new google.visualization.DataTable();
    data.addColumn('string', '');
    data.addColumn('number', Joomla.JText._('COM_TKDCLUB_SIDEBAR_TRAININGS'));

    for (var trainer of Tkdclub.trainerdata) {
        data.addRow([trainer.trainer_name, trainer.sums.trainings]);
    }

    var colors = Tkdclub.getChartColors();
    var options = {
        backgroundColor: 'transparent',
        title: Joomla.JText._('COM_TKDCLUB_STATISTIC_TRAININGS_PER_TRAINER'),
        titleTextStyle: { fontSize: 16, color: colors.text },
        "colors": ["#3366CC"],
        legend: { position: 'none' },
        chartArea: { left: 70, right: 20, top: 50, bottom: 140 },
        hAxis: { slantedText: true, slantedTextAngle: 45, textStyle: { fontSize: 14, color: colors.text } },
        vAxis: {
            minValue: 0,
            textStyle: { fontSize: 14, color: colors.text },
            baselineColor: colors.text,
            gridlines: { color: colors.line },
            minorGridlines: { color: colors.minorLine }
        }
    };

    var chart = new google.visualization.ColumnChart(document.getElementById("chart_trainers"));
    chart.draw(data, options);
}

/**
 * Draws all training charts, they always fill the width of their container
 */
Tkdclub.drawTrainingcharts = function () {
    Tkdclub.drawTrainingsDistChart();
    Tkdclub.drawTrainingYearsChart();
    Tkdclub.drawParticipantsChart();
    Tkdclub.drawTrainersChart();
}

/**
 * Write Trainingsdata to DOM
 */
Tkdclub.writeTrainings = function () {
    var unpaid = 0;
    var unpaid_sum = 0;
    var currency = Tkdclub.trainingsdata.currency;
    var trainerdata = Tkdclub.trainerdata;
    var l = trainerdata.length;
    for (var i = 0; i < l; i++) {
        unpaid += trainerdata[i]['sums']['unpaid'];
        unpaid_sum += trainerdata[i]['sums']['unpaid_sum'];
    }

    // One line with the number of trainings for every type
    for (var type in Tkdclub.trainingsdata.sums.types) {
        var line = document.createElement('div');
        line.className = 'stats-text';
        line.textContent = type + ': ' + Tkdclub.trainingsdata.sums.types[type];
        document.getElementById('tkdclub-trainingtypes').appendChild(line);
    }

    document.getElementById('tkdclub-unpaidtrainings').textContent += ' ' + unpaid;
    document.getElementById('tkdclub-unpaidsum').textContent += ' ' + Math.round(unpaid_sum * 100) / 100 + ' ' + currency;
    document.getElementById('tkdclub-alltrainings').textContent += ' ' + Tkdclub.trainingsdata.sums['trainings'];
    document.getElementById('tkdclub-averageparts').textContent += ' ' + Tkdclub.trainingsdata.sums['average'];
}
