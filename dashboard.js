document.addEventListener(
    'DOMContentLoaded',
    function () {

        // ==========================================
        // AMBIL ELEMEN DATA GRAFIK
        // ==========================================

        const chartDataElement =
            document.getElementById(
                'attendanceChartData'
            );

        const chartCanvas =
            document.getElementById(
                'attendanceChart'
            );


        // ==========================================
        // CEK ELEMEN
        // ==========================================

        if (
            !chartDataElement ||
            !chartCanvas
        ) {
            return;
        }


        // ==========================================
        // AMBIL DATA DARI PHP
        // ==========================================

        let attendanceData;

        try {

            attendanceData =
                JSON.parse(
                    chartDataElement.dataset.chart
                );

        } catch (error) {

            console.error(
                'Data grafik tidak valid:',
                error
            );

            return;
        }


        // ==========================================
        // DATA GRAFIK
        // ==========================================

        const labels = [
            'Hadir',
            'Izin',
            'Sakit',
            'Alpa'
        ];


        const values = [

            Number(
                attendanceData.hadir
                ?? 0
            ),

            Number(
                attendanceData.izin
                ?? 0
            ),

            Number(
                attendanceData.sakit
                ?? 0
            ),

            Number(
                attendanceData.alpa
                ?? 0
            )

        ];


        // ==========================================
        // BUAT GRAFIK
        // ==========================================

        new Chart(
            chartCanvas,
            {

                type: 'bar',

                data: {

                    labels: labels,

                    datasets: [

                        {

                            label:
                                'Jumlah Absensi',

                            data:
                                values,

                            backgroundColor: [

                                'rgba(25, 135, 84, 0.75)',

                                'rgba(13, 110, 253, 0.75)',

                                'rgba(255, 193, 7, 0.75)',

                                'rgba(220, 53, 69, 0.75)'

                            ],

                            borderColor: [

                                'rgb(25, 135, 84)',

                                'rgb(13, 110, 253)',

                                'rgb(255, 193, 7)',

                                'rgb(220, 53, 69)'

                            ],

                            borderWidth:
                                1,

                            borderRadius:
                                8,

                            maxBarThickness:
                                70

                        }

                    ]

                },


                options: {

                    responsive:
                        true,

                    maintainAspectRatio:
                        false,


                    plugins: {

                        legend: {

                            display:
                                false

                        },


                        tooltip: {

                            callbacks: {

                                label:
                                    function (
                                        context
                                    ) {

                                        return (
                                            ' ' +
                                            context.raw +
                                            ' data absensi'
                                        );

                                    }

                            }

                        }

                    },


                    scales: {

                        y: {

                            beginAtZero:
                                true,

                            ticks: {

                                precision:
                                    0

                            },

                            grid: {

                                color:
                                    'rgba(0, 0, 0, 0.05)'

                            }

                        },


                        x: {

                            grid: {

                                display:
                                    false

                            }

                        }

                    }

                }

            }
        );

    }
);