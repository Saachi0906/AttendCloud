
document.addEventListener('DOMContentLoaded', () => {

    // =====================================
    // STUDENT REPORT FILTERING
    // =====================================

    const search = document.getElementById(
        'reportSearch'
    );

    const lowOnly = document.getElementById(
        'lowAttendanceOnly'
    );

    const rows = document.querySelectorAll(
        '.report-student-row'
    );

    const noMatches = document.getElementById(
        'reportNoMatches'
    );

    function filterStudents() {

        const term = search.value
            .trim()
            .toLowerCase();

        let visible = 0;

        rows.forEach(row => {

            const matchesSearch = row.textContent
                .toLowerCase()
                .includes(term);

            const matchesStatus =
                !lowOnly.checked
                || row.dataset.low === '1';

            const show =
                matchesSearch && matchesStatus;

            row.hidden = !show;

            if (show) visible++;

        });

        noMatches.hidden =
            visible > 0 || rows.length === 0;
    }

    if (search && lowOnly && noMatches) {

        search.addEventListener(
            'input',
            filterStudents
        );

        lowOnly.addEventListener(
            'change',
            filterStudents
        );
    }

    // =====================================
    // CHART CONFIGURATION
    // =====================================

    const dataElement = document.getElementById(
        'reportChartData'
    );

    if (!dataElement) return;

    if (typeof Chart === 'undefined') {

        console.error('Chart.js could not be loaded.');

        document.querySelectorAll(
            '.report-chart-container'
        ).forEach(container => {

            container.textContent =
                'Charts unavailable. Please check your internet connection.';

        });

        return;
    }

    const data = JSON.parse(
        dataElement.textContent
    );

    Chart.defaults.font.family =
        'Inter, -apple-system, BlinkMacSystemFont, sans-serif';

    Chart.defaults.color = '#718096';

    // =====================================
    // ATTENDANCE TREND
    // =====================================

    const trendCanvas = document.getElementById(
        'attendanceTrendChart'
    );

    if (trendCanvas) {

        new Chart(trendCanvas, {

            type: 'line',

            data: {

                labels: data.trend.map(
                    day => day.label
                ),

                datasets: [

                    {
                        label: 'Attendance',

                        data: data.trend.map(
                            day => day.percentage
                        ),

                        borderColor: '#345cb0',

                        backgroundColor:
                            'rgba(52, 92, 176, 0.10)',

                        fill: true,

                        tension: 0.35,

                        borderWidth: 2.5,

                        pointRadius: 3,

                        pointHoverRadius: 6,

                        spanGaps: false
                    },

                    {
                        label: 'Minimum Threshold',

                        data: data.trend.map(
                            () => data.threshold
                        ),

                        borderColor: '#c94c4c',

                        borderDash: [6, 6],

                        borderWidth: 1.5,

                        pointRadius: 0,

                        fill: false
                    }

                ]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    mode: 'index',
                    intersect: false
                },

                plugins: {

                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },

                    tooltip: {

                        callbacks: {

                            label(context) {

                                return context.dataset.label
                                    + ': '
                                    + context.parsed.y
                                    + '%';
                            }
                        }
                    }
                },

                scales: {

                    y: {

                        min: 0,

                        max: 100,

                        ticks: {

                            stepSize: 25,

                            callback: value => value + '%'
                        },

                        grid: {
                            color: '#edf0f5'
                        }
                    },

                    x: {

                        grid: {
                            display: false
                        },

                        ticks: {
                            maxTicksLimit: 10
                        }
                    }
                }
            }
        });
    }

    // =====================================
    // ATTENDANCE DISTRIBUTION
    // =====================================

    const distributionCanvas =
        document.getElementById(
            'attendanceDistributionChart'
        );

    if (distributionCanvas) {

        const total = data.distribution.reduce(
            (sum, value) => sum + value,
            0
        );

        if (total === 0) {

            distributionCanvas.parentElement.textContent =
                'No attendance data for this period.';

            return;
        }

        new Chart(distributionCanvas, {

            type: 'doughnut',

            data: {

                labels: [
                    'Present',
                    'Late',
                    'Absent',
                    'Excused',
                    'Unmarked'
                ],

                datasets: [{

                    data: data.distribution,

                    backgroundColor: [
                        '#27866b',
                        '#e3ad53',
                        '#c94c4c',
                        '#7398df',
                        '#cbd5e1'
                    ],

                    borderColor: '#ffffff',

                    borderWidth: 4,

                    hoverOffset: 6

                }]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '70%',

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            usePointStyle: true,

                            padding: 14,

                            boxWidth: 10
                        }
                    },

                    tooltip: {

                        callbacks: {

                            label(context) {

                                const value = context.raw;

                                const percentage =
                                    ((value / total) * 100)
                                        .toFixed(1);

                                return context.label
                                    + ': '
                                    + value
                                    + ' ('
                                    + percentage
                                    + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

});
