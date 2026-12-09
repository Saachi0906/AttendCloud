
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // INITIALIZE ICONS
    // =====================================

    if (window.lucide) {
        window.lucide.createIcons();
    }

    // =====================================
    // RESPONSIVE SIDEBAR
    // =====================================

    const sidebar = document.getElementById("sidebar");

    const menuToggle = document.getElementById("menuToggle");

    const overlay = document.getElementById("sidebarOverlay");

    if (sidebar && menuToggle && overlay) {

        menuToggle.addEventListener("click", () => {

            sidebar.classList.toggle("open");
            overlay.classList.toggle("visible");

        });

        overlay.addEventListener("click", () => {

            sidebar.classList.remove("open");
            overlay.classList.remove("visible");

        });

    }

    // =====================================
    // CHART CONFIGURATION
    // =====================================

    const data = window.attendanceChartData;

    if (!data || typeof Chart === "undefined") {
        return;
    }

    Chart.defaults.font.family =
        '-apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif';

    Chart.defaults.color = "#718096";

    // =====================================
    // WEEKLY ATTENDANCE BAR CHART
    // =====================================

    const weeklyCanvas =
        document.getElementById("weeklyAttendanceChart");

    if (weeklyCanvas) {

        new Chart(weeklyCanvas, {

            type: "bar",

            data: {

                labels: data.labels,

                datasets: [

                    {
                        label: "Present",
                        data: data.present,
                        backgroundColor: "#6489d0",
                        borderRadius: 5,
                        maxBarThickness: 24
                    },

                    {
                        label: "Absent",
                        data: data.absent,
                        backgroundColor: "#e1a0a0",
                        borderRadius: 5,
                        maxBarThickness: 24
                    },

                    {
                        label: "Late",
                        data: data.late,
                        backgroundColor: "#e7bc70",
                        borderRadius: 5,
                        maxBarThickness: 24
                    }

                ]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        position: "bottom",
                        labels: {
                            usePointStyle: true,
                            padding: 18,
                            boxWidth: 8,
                            font: {
                                size: 11
                            }
                        }
                    }

                },

                scales: {

                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 10
                            }
                        }
                    },

                    y: {
                        beginAtZero: true,
                        suggestedMax: 10,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            color: "#edf0f5"
                        }
                    }

                }

            }

        });

    }

    // =====================================
    // ATTENDANCE RATE DOUGHNUT CHART
    // =====================================

    const rateCanvas =
        document.getElementById("attendanceRateChart");

    if (rateCanvas) {

        const hasRecords = data.totalRecords > 0;

        new Chart(rateCanvas, {

            type: "doughnut",

            data: {

                labels: hasRecords
                    ? ["Attended", "Absent"]
                    : ["No records"],

                datasets: [

                    {
                        data: hasRecords
                            ? [data.rate, 100 - data.rate]
                            : [100],

                        backgroundColor: hasRecords
                            ? ["#38987d", "#e1a0a0"]
                            : ["#e3e8ef"],

                        borderWidth: 0,
                        hoverOffset: 4
                    }

                ]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,
                cutout: "79%",

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        enabled: hasRecords,

                        callbacks: {

                            label: (context) => {
                                return `${context.label}: ${context.raw}%`;
                            }

                        }

                    }

                }

            }

        });

    }

});
