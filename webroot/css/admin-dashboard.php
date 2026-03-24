.adb-page {
background:
radial-gradient(circle at top right, rgba(250, 208, 44, 0.14), transparent 26%),
linear-gradient(180deg, #fffdf7 0%, #fff8e8 100%);
}

.adb-role-pill {
display: inline-flex;
align-items: center;
justify-content: center;
min-height: 34px;
padding: 0 12px;
border-radius: 999px;
background: var(--brand-yellow-soft);
border: 1px solid rgba(120, 98, 44, 0.12);
font-size: 0.75rem;
font-weight: 800;
color: var(--text-main);
}

.adb-stats-row .db-stat-card {
position: relative;
overflow: hidden;
}

.adb-stats-row .db-stat-card::after {
content: '';
position: absolute;
inset: auto -24px -24px auto;
width: 88px;
height: 88px;
border-radius: 50%;
background: rgba(250, 208, 44, 0.16);
}

.adb-stat-label {
position: relative;
z-index: 1;
font-size: 0.78rem;
font-weight: 800;
letter-spacing: 0.06em;
text-transform: uppercase;
color: var(--text-soft);
}

.adb-stat-foot {
position: relative;
z-index: 1;
color: var(--text-soft);
line-height: 1.55;
}

.adb-overview-grid {
display: grid;
grid-template-columns: 1.35fr 0.95fr;
gap: 18px;
}

.adb-panel,
.adb-queue-card,
.adb-alert-card,
.adb-member-card {
background: rgba(255, 255, 255, 0.92);
border: 1px solid var(--border-soft);
border-radius: 24px;
box-shadow: var(--shadow-soft);
}

.adb-panel {
padding: 24px;
}

.adb-panel-head {
display: flex;
align-items: flex-start;
justify-content: space-between;
gap: 14px;
margin-bottom: 18px;
}

.adb-status-dot {
display: inline-flex;
align-items: center;
gap: 8px;
padding: 8px 14px;
border-radius: 999px;
background: #f4fbf4;
color: #2e7d32;
font-size: 0.78rem;
font-weight: 800;
white-space: nowrap;
}

.adb-status-dot::before {
content: '';
width: 8px;
height: 8px;
border-radius: 50%;
background: currentColor;
}

.adb-mini-grid {
display: grid;
grid-template-columns: repeat(2, minmax(0, 1fr));
gap: 14px;
}

.adb-mini-card {
padding: 18px;
border-radius: 20px;
background: var(--brand-offwhite);
border: 1px solid rgba(120, 98, 44, 0.08);
}

.adb-mini-card strong {
display: block;
margin: 10px 0 6px;
font-size: 1.35rem;
line-height: 1.1;
color: var(--text-main);
}

.adb-mini-card p {
margin: 0;
color: var(--text-soft);
line-height: 1.6;
}

.adb-mini-label {
font-size: 0.76rem;
font-weight: 800;
letter-spacing: 0.05em;
text-transform: uppercase;
color: var(--text-soft);
}

.adb-feed-list {
display: flex;
flex-direction: column;
gap: 14px;
}

.adb-feed-item {
display: grid;
grid-template-columns: 88px 1fr;
gap: 14px;
align-items: start;
padding-bottom: 14px;
border-bottom: 1px solid rgba(120, 98, 44, 0.1);
}

.adb-feed-item:last-child {
border-bottom: none;
padding-bottom: 0;
}

.adb-feed-time {
display: inline-flex;
align-items: center;
justify-content: center;
min-height: 34px;
padding: 0 10px;
border-radius: 999px;
background: var(--brand-yellow-soft);
font-size: 0.76rem;
font-weight: 800;
color: var(--text-main);
}

.adb-feed-copy strong,
.adb-queue-card h3,
.adb-alert-card h3,
.adb-member-card h3 {
display: block;
margin: 0 0 6px;
font-size: 1.05rem;
color: var(--text-main);
}

.adb-feed-copy p,
.adb-queue-copy,
.adb-alert-card p,
.adb-member-card p {
margin: 0;
color: var(--text-soft);
line-height: 1.65;
}

.adb-queue-grid,
.adb-alert-grid,
.adb-members-grid {
display: grid;
grid-template-columns: repeat(2, minmax(0, 1fr));
gap: 18px;
}

.adb-queue-card,
.adb-alert-card,
.adb-member-card {
padding: 22px;
}

.adb-queue-top,
.adb-member-head {
display: flex;
align-items: flex-start;
justify-content: space-between;
gap: 12px;
margin-bottom: 14px;
}

.adb-member-head {
justify-content: flex-start;
align-items: center;
}

.adb-member-head .db-user-avatar {
width: 46px;
height: 46px;
}

.adb-member-head p {
font-size: 0.92rem;
}

.adb-queue-tag {
display: inline-flex;
align-items: center;
justify-content: center;
min-height: 28px;
padding: 0 10px;
margin-bottom: 10px;
border-radius: 999px;
background: var(--brand-cream-2);
border: 1px solid rgba(120, 98, 44, 0.1);
font-size: 0.74rem;
font-weight: 800;
color: var(--text-main);
}

.adb-priority,
.adb-table-pill {
display: inline-flex;
align-items: center;
justify-content: center;
min-height: 30px;
padding: 0 10px;
border-radius: 999px;
font-size: 0.75rem;
font-weight: 800;
white-space: nowrap;
}

.adb-priority--high,
.adb-table-pill--warning {
background: #fff4e5;
color: #b26a00;
}

.adb-priority--medium {
background: #edf6ff;
color: #1f5d99;
}

.adb-priority--low,
.adb-table-pill--ok {
background: #f4fbf4;
color: #2e7d32;
}

.adb-table-pill--pending {
background: #f4efff;
color: #6b4bb6;
}

.adb-check-list {
margin: 14px 0 0;
padding-left: 18px;
color: var(--text-soft);
}

.adb-check-list li + li {
margin-top: 8px;
}

.adb-queue-meta,
.adb-member-meta {
display: flex;
align-items: center;
justify-content: space-between;
gap: 12px;
margin-top: 16px;
padding-top: 14px;
border-top: 1px solid rgba(120, 98, 44, 0.1);
color: var(--text-light);
font-size: 0.82rem;
}

.adb-table-wrap {
overflow-x: auto;
border-radius: 24px;
background: rgba(255, 255, 255, 0.92);
border: 1px solid var(--border-soft);
box-shadow: var(--shadow-soft);
}

.adb-table {
width: 100%;
border-collapse: collapse;
min-width: 760px;
}

.adb-table thead th {
padding: 18px 20px;
text-align: left;
font-size: 0.78rem;
letter-spacing: 0.06em;
text-transform: uppercase;
color: var(--text-soft);
background: #fffdf7;
border-bottom: 1px solid rgba(120, 98, 44, 0.1);
}

.adb-table tbody td {
padding: 18px 20px;
vertical-align: middle;
border-bottom: 1px solid rgba(120, 98, 44, 0.08);
color: var(--text-main);
}

.adb-table tbody tr:last-child td {
border-bottom: none;
}

.adb-table td strong {
display: block;
margin-bottom: 4px;
}

.adb-table td span {
color: var(--text-soft);
}

.adb-metric-row {
display: grid;
grid-template-columns: repeat(3, minmax(0, 1fr));
gap: 12px;
margin-top: 18px;
}

.adb-metric-row div {
padding: 14px;
border-radius: 18px;
background: var(--brand-offwhite);
border: 1px solid rgba(120, 98, 44, 0.08);
}

.adb-metric-row span {
display: block;
margin-bottom: 8px;
font-size: 0.76rem;
font-weight: 800;
letter-spacing: 0.04em;
text-transform: uppercase;
color: var(--text-soft);
}

.adb-metric-row strong {
font-size: 1.25rem;
line-height: 1.1;
color: var(--text-main);
}

@media (max-width: 1080px) {
.adb-overview-grid,
.adb-queue-grid,
.adb-alert-grid,
.adb-members-grid {
grid-template-columns: 1fr;
}
}

@media (max-width: 720px) {
.adb-mini-grid,
.adb-metric-row {
grid-template-columns: 1fr;
}

.adb-feed-item {
grid-template-columns: 1fr;
}

.adb-queue-top,
.adb-member-head,
.adb-queue-meta,
.adb-member-meta {
flex-direction: column;
align-items: flex-start;
}
}
