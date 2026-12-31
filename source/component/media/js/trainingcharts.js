/**
 * @package    Taekwondo Club
 * @copyright  Copyright (C) 2018 Markus Moser. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// define a bunch of colors for different training types
Tkdclub.colorsTypes = ["#ff6666", "#4d4dff", "#00cc00", "#ffff4d", "#cc00cc"];

/**
 * Prepares the data of the charts with training types and years
 *
 * The first row contains the training types, the other rows contain the year and the values of every type.
 * Only the latest years are used, as many as selected above the charts, 0 means all years.
 */
Tkdclub.getYearsData = function (rows) {
    var years = rows.slice(1);

    if (Tkdclub.trainingsdata.chart_years > 0) {
        years = years.slice(-Tkdclub.trainingsdata.chart_years);
    }

    return {
        labels: years.map(function (row) { return String(row[0]); }),
        datasets: rows[0].slice(1).map(function (type, i) {
            var color = Tkdclub.colorsTypes[i % Tkdclub.colorsTypes.length];

            return {
                label: type,
                data: years.map(function (row) { return row[i + 1]; }),
                backgroundColor: color,
                borderColor: color
            };
        })
    };
}

/**
 * TRAININGS DISTRIBUTION chart
 */
Tkdclub.drawTrainingsDistChart = function () {
    var types = Tkdclub.trainingsdata.sums.types;

    Tkdclub.drawChart('chart_trainingstypes', 'pie', Joomla.Text._('COM_TKDCLUB_STATISTIC_TRAINTYPES_DIST'), {
        labels: Object.keys(types),
        datasets: [{ data: Object.values(types), backgroundColor: Tkdclub.colorsTypes }]
    });
}

/**
 * TRAININGNUMBERS chart
 */
Tkdclub.drawTrainingYearsChart = function () {
    var data = Tkdclub.getYearsData(Tkdclub.trainingsdata.TrainingYearsChart);
    data.datasets.forEach(function (dataset) { dataset.borderWidth = 0; });

    Tkdclub.drawChart('chart_trainingyears', 'bar', Joomla.Text._('COM_TKDCLUB_STATISTIC_TRAININGS_PER_YEAR'), data, { stacked: true });
}

/**
 * PARTICIPANTS PER TRAINING/YEAR chart
 */
Tkdclub.drawParticipantsChart = function () {
    var data = Tkdclub.getYearsData(Tkdclub.trainingsdata.ParticipantsYearChart);

    Tkdclub.drawChart('chart_participants', 'line', Joomla.Text._('COM_TKDCLUB_STATISTIC_AVERAGE_PARTICIPANTS'), data);
}

// Shows the chart with the trainers all trainings or the training types?
Tkdclub.showTrainerTypes = false;

/**
 * TRAININGS PER TRAINER chart, counts the trainings as trainer and as assistent
 */
Tkdclub.drawTrainersChart = function () {
    var trainers = Tkdclub.trainerdata || [];
    var datasets;

    if (Tkdclub.showTrainerTypes) {
        // One dataset for every type, in the same order and with the same colors as in the other charts
        datasets = Object.keys(Tkdclub.trainingsdata.sums.types).map(function (type, i) {
            return {
                label: type,
                data: trainers.map(function (trainer) {
                    var sums = trainer.sums.types[type];
                    return sums ? sums.trainings : 0;
                }),
                backgroundColor: Tkdclub.colorsTypes[i % Tkdclub.colorsTypes.length]
            };
        });
    } else {
        datasets = [{
            label: Joomla.Text._('COM_TKDCLUB_SIDEBAR_TRAININGS'),
            data: trainers.map(function (trainer) { return trainer.sums.trainings; }),
            backgroundColor: '#3366CC'
        }];
    }

    Tkdclub.drawChart('chart_trainers', 'bar', Joomla.Text._('COM_TKDCLUB_STATISTIC_TRAININGS_PER_TRAINER'), {
        labels: trainers.map(function (trainer) { return trainer.trainer_name; }),
        datasets: datasets
    }, { stacked: Tkdclub.showTrainerTypes, rotation: 45 });
}

/**
 * Selects the number of years in the charts, the component parameters contain the number to start with
 */
Tkdclub.initChartYears = function () {
    document.querySelectorAll('#tkdclub-chartyears input').forEach(function (input) {
        input.checked = Number(input.value) === Tkdclub.trainingsdata.chart_years;

        input.addEventListener('change', function () {
            Tkdclub.trainingsdata.chart_years = Number(input.value);
            Tkdclub.drawTrainingYearsChart();
            Tkdclub.drawParticipantsChart();
        });
    });
}

/**
 * Switches the chart with the trainers between all trainings and the training types
 */
Tkdclub.initTrainerTypesButton = function () {
    var button = document.getElementById('tkdclub-trainertypes');

    button.addEventListener('click', function () {
        Tkdclub.showTrainerTypes = !Tkdclub.showTrainerTypes;
        button.textContent = Joomla.Text._(Tkdclub.showTrainerTypes ? 'COM_TKDCLUB_STATISTIC_SHOW_ALL' : 'COM_TKDCLUB_STATISTIC_SHOW_TYPES');
        Tkdclub.drawTrainersChart();
    });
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

    document.getElementById('tkdclub-unpaidtrainings').textContent += ' ' + unpaid;
    document.getElementById('tkdclub-unpaidsum').textContent += ' ' + Math.round(unpaid_sum * 100) / 100 + ' ' + currency;
    document.getElementById('tkdclub-alltrainings').textContent += ' ' + Tkdclub.trainingsdata.sums['trainings'];
    document.getElementById('tkdclub-averageparts').textContent += ' ' + Tkdclub.trainingsdata.sums['average'];
}
