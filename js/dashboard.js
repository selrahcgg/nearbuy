/*
 * NearBuy monitoring dashboard.
 * Every value from the JSON endpoint is placed with textContent — never
 * innerHTML — because usernames and details are controlled by attackers.
 */
(function () {
    'use strict';

    var REFRESH_MS = 60000;
    var canvas = document.getElementById('failed-chart');
    var chart = null;
    var timer = null;

    var flagLabels = {
        IP_OVER_THRESHOLD: 'IP over threshold',
        ACCOUNT_TARGETED: 'Account targeted',
        OTP_GUESSING: 'OTP guessing',
        OFF_HOURS_LOGIN: 'Off-hours log-in'
    };

    function formatStamp(value) {
        if (!value) {
            return '—';
        }
        var date = new Date(String(value).replace(' ', 'T') + '+08:00');
        if (isNaN(date.getTime())) {
            return String(value);
        }
        return new Intl.DateTimeFormat('en-PH', {
            timeZone: 'Asia/Manila',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit'
        }).format(date);
    }

    function cell(text, extraClass) {
        var td = document.createElement('td');
        if (extraClass) {
            td.className = extraClass;
        }
        td.textContent = text === null || text === undefined || text === '' ? '—' : String(text);
        return td;
    }

    function codeCell(text) {
        var td = document.createElement('td');
        var code = document.createElement('code');
        code.textContent = text === null || text === undefined || text === '' ? '—' : String(text);
        td.appendChild(code);
        return td;
    }

    function emptyRow(tbody, columns, message) {
        var tr = document.createElement('tr');
        var td = document.createElement('td');
        td.colSpan = columns;
        td.className = 'muted';
        td.textContent = message;
        tr.appendChild(td);
        tbody.appendChild(tr);
    }

    function badge(text, kind) {
        var span = document.createElement('span');
        span.className = 'badge' + (kind ? ' badge-' + kind : '');
        span.textContent = text;
        return span;
    }

    function renderSummary(summary) {
        Object.keys(summary || {}).forEach(function (key) {
            var target = document.querySelector('[data-stat="' + key + '"]');
            if (target) {
                target.textContent = String(summary[key]);
            }
        });
    }

    function renderChart(chartData) {
        if (!canvas || typeof window.Chart === 'undefined') {
            var fallback = document.getElementById('chart-fallback');
            if (fallback) {
                fallback.textContent = 'Chart.js could not load, so the bar chart is unavailable. The tables below are still live.';
            }
            return;
        }
        var labels = (chartData && chartData.labels) || [];
        var values = (chartData && chartData.values) || [];
        if (chart === null) {
            chart = new window.Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Failed log-ins',
                        data: values,
                        backgroundColor: '#0f766e',
                        borderColor: '#0b5c56',
                        borderWidth: 1,
                        borderRadius: 4,
                        maxBarThickness: 22
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 350 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return String(context.parsed.y) + ' failed log-in(s)';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { maxRotation: 60, minRotation: 0, color: '#5a6b73', font: { size: 10 } }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, color: '#5a6b73' },
                            grid: { color: '#e6eeee' }
                        }
                    }
                }
            });
        } else {
            chart.data.labels = labels;
            chart.data.datasets[0].data = values;
            chart.update();
        }
        var fallback = document.getElementById('chart-fallback');
        if (fallback) {
            fallback.textContent = 'Hover a bar to see the exact number. Updated from the protected JSON endpoint.';
        }
    }

    function renderTopIps(rows) {
        var tbody = document.getElementById('top-ips-body');
        if (!tbody) {
            return;
        }
        tbody.textContent = '';
        if (!rows || !rows.length) {
            emptyRow(tbody, 4, 'No failed log-ins in the last 24 hours.');
            return;
        }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            tr.appendChild(codeCell(row.ip_address));
            tr.appendChild(cell(row.failures));
            tr.appendChild(cell(row.usernames));
            var td = document.createElement('td');
            td.appendChild(row.blocked ? badge('Blocked', 'danger') : badge('Not blocked', ''));
            tr.appendChild(td);
            tbody.appendChild(tr);
        });
    }

    function renderFlags(rows) {
        var tbody = document.getElementById('flags-body');
        if (!tbody) {
            return;
        }
        tbody.textContent = '';
        if (!rows || !rows.length) {
            emptyRow(tbody, 5, 'No flags yet. Run the monitoring script to scan the last 24 hours.');
            return;
        }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            var sev = document.createElement('td');
            sev.appendChild(badge(String(row.severity || ''), String(row.severity || '').toLowerCase()));
            tr.appendChild(sev);
            tr.appendChild(cell(flagLabels[row.pattern] || row.pattern));
            tr.appendChild(codeCell(row.target));
            tr.appendChild(cell(row.details));
            tr.appendChild(cell(formatStamp(row.created_at)));
            tbody.appendChild(tr);
        });
    }

    function renderEvents(rows) {
        var tbody = document.getElementById('events-body');
        if (!tbody) {
            return;
        }
        tbody.textContent = '';
        if (!rows || !rows.length) {
            emptyRow(tbody, 6, 'No events match these filters.');
            return;
        }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            tr.appendChild(cell(formatStamp(row.created_at), 'nowrap'));
            var eventTd = document.createElement('td');
            var eventSpan = document.createElement('span');
            eventSpan.className = 'event-type';
            eventSpan.textContent = row.event_type || '';
            eventTd.appendChild(eventSpan);
            tr.appendChild(eventTd);
            tr.appendChild(codeCell(row.username_typed));
            tr.appendChild(cell(row.user_id));
            tr.appendChild(codeCell(row.ip_address));
            var details = document.createElement('td');
            details.textContent = row.details || '';
            var ua = document.createElement('span');
            ua.className = 'muted small';
            ua.textContent = row.user_agent || '';
            details.appendChild(ua);
            tr.appendChild(details);
            tbody.appendChild(tr);
        });
    }

    function setStatus(text, isError) {
        var status = document.getElementById('live-status');
        if (!status) {
            return;
        }
        status.textContent = text;
        status.classList.toggle('status-error', !!isError);
    }

    function load() {
        var query = window.location.search || '';
        var url = 'dashboard_data.php' + query;
        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        }).then(function (response) {
            if (response.status === 403) {
                // The admin session ended (idle timeout or logged out elsewhere).
                window.location.href = 'login.php?timeout=1';
                throw new Error('Session ended');
            }
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        }).then(function (data) {
            if (!data || !data.ok) {
                throw new Error('The endpoint refused the request.');
            }
            renderSummary(data.summary);
            renderChart(data.chart);
            renderTopIps(data.top_ips);
            renderFlags(data.flags);
            renderEvents(data.events);
            setStatus('Live · updated ' + data.generated_label + ' · refreshes every 60 seconds', false);
            var note = document.getElementById('events-note');
            if (note) {
                note.textContent = 'Showing up to 50 rows · filter values come from the current URL · last refresh ' + data.generated_label + '.';
            }
        }).catch(function (error) {
            setStatus('Live data unavailable (' + error.message + '). Retrying in 60 seconds.', true);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        load();
        timer = window.setInterval(load, REFRESH_MS);
    });

    window.addEventListener('beforeunload', function () {
        if (timer) {
            window.clearInterval(timer);
        }
    });
}());