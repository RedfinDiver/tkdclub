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

/**
 * Writes the trainings table to DOM
 */
Tkdclub.writeTrainerTable = function () {
    Tkdclub.createTable('tkdclub-trainingstable', 'trainings-table');
    Tkdclub.addDataToTable('tkdclub-trainingstable', Tkdclub.trainerdata);
}

/**
 * Creates a table
 */
Tkdclub.createTable = function (id, where) {
    var table = '<table id="' + id + '" class="table table-striped"><thead>';
    table += '<tr><th></th>';
    table += '<th>' + Joomla.JText._('COM_TKDCLUB_SIDEBAR_TRAININGS') + '</th>';

    var types = Object.keys(Tkdclub.trainingsdata.sums.types);

    for (type of types) {
        table += '<th>' + type + '</th>';
    }

    table += '<th>' + Joomla.JText._('COM_TKDCLUB_TRAINING_NOT_PAID') + '</th>';
    table += '<th>' + Joomla.JText._('COM_TKDCLUB_SUM') + '</th>';
    table += '<th></th></tr></thead>';
    table += '<tbody></tbody>';
    table += '</table>';
    document.getElementById(where).innerHTML = table;
}

/**
 * Adds Data to table
 */
Tkdclub.addDataToTable = function (id, data) {

    // first get training types
    var types = Object.keys(Tkdclub.trainingsdata.sums.types);

    var rows = '';

    // Iterate through the data
    for (var trainer of data) {

        var trainer_types = trainer.sums.types;
        if (trainer.sex == 'male') {
            var asTrainer = Joomla.JText._('COM_TKDCLUB_STATISTIC_AS_TRAINER_MALE');
            var asAssistent = Joomla.JText._('COM_TKDCLUB_STATISTIC_AS_ASSISTENT_MALE');
        } else {
            var asTrainer = Joomla.JText._('COM_TKDCLUB_STATISTIC_AS_TRAINER_FEMALE');
            var asAssistent = Joomla.JText._('COM_TKDCLUB_STATISTIC_AS_ASSISTENT_FEMALE');
        }
        var acomma = '';

        rows += '<tr>';
        rows += '<td><strong>' + trainer.trainer_name + '</strong></td>';
        rows += '<td><strong>' + trainer.sums.trainings + '</strong>';
        rows += '<div class="small">';
        if (trainer.sums.trainer > 0) {
            rows += trainer.sums.trainer + asTrainer;
            acomma = ', ';
        }
        if (trainer.sums.assistent > 0) {
            rows += acomma;
            rows += trainer.sums.assistent + asAssistent;
        }
        rows += '</div>'
        rows += '</td>'

        for (type of types) {
            if (trainer_types[type]) {
                var tcomma = '';
                rows += '<td><strong>' + trainer_types[type]['trainings'] + '</strong>';
                rows += '<div class="small">';
                if (trainer_types[type]['trainer'] > 0) {
                    rows += trainer_types[type]['trainer'] + asTrainer;
                    tcomma = ', '
                }
                if (trainer_types[type]['assistent'] > 0) {
                    rows += tcomma;
                    rows += trainer_types[type]['assistent'] + asAssistent;
                }

                rows += '</div>';
                rows += '</td>';
            }
            else {
                rows += '<td>0</td>';
            }
        }

        rows += '<td><strong>' + trainer.sums.unpaid + '</strong></td>';
        rows += '<td><strong>' + trainer.sums.unpaid_sum + '</strong></td>';

        // The button is only shown to users who are allowed to pay
        if (trainer.sums.unpaid > 0 && Joomla.getOptions('com_tkdclub.canPay')) {
            var url_pay = 'index.php?option=com_tkdclub&view=statistics&task=trainings.paytrainings&member_id='
                + trainer.trainer_id
                + '&name=' + encodeURIComponent(trainer.trainer_name)
                + '&' + Joomla.optionsStorage['csrf.token'] + '=1';

            rows += '<td><a href="' + url_pay + '" class="btn btn-success btn-sm">';
            rows += '<span class=""></span>' + Joomla.JText._('COM_TKDCLUB_TRAINING_PAY') + '</a></td>';
        } else {
            rows += '<td></td>';
        }
        rows += '</tr>'
    }

    document.getElementById(id).getElementsByTagName("tbody")[0].innerHTML += rows;
}