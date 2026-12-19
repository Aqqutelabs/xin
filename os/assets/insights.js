(function () {
    let data = null;
    let activeView = 'overview';
    let review = '';
    let loading = false;
    const q = (selector, root = document) => root.querySelector(selector);
    const esc = value => String(value ?? '').replace(/[&<>'"]/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' })[char]);
    const duration = seconds => {
        const hours = Math.floor((Number(seconds) || 0) / 3600);
        const minutes = Math.floor(((Number(seconds) || 0) % 3600) / 60);
        return hours ? `${hours}h${minutes ? ` ${minutes}m` : ''}` : `${minutes}m`;
    };
    const amount = (minor, currency) => new Intl.NumberFormat(undefined, { style: 'currency', currency, maximumFractionDigits: 2 }).format((Number(minor) || 0) / 100);
    const dateLabel = value => value ? new Date(`${value}T12:00:00+01:00`).toLocaleDateString([], { dateStyle: 'medium' }) : '';
    const currentPeriod = () => q('#insights-period')?.value || 'week';

    async function loadInsights() {
        if (loading) return;
        loading = true;
        review = '';
        const target = q('#insights-content');
        if (target) target.innerHTML = '<section class="panel"><div class="skeleton"></div></section>';
        try {
            data = await apiGet('insights-bootstrap', { period: currentPeriod() });
            render();
        } catch (error) {
            if (target) target.innerHTML = '<section class="panel insight-empty"><strong>Insights unavailable</strong><p>' + esc(error.message) + '</p><button class="secondary" type="button" data-insights-retry>Try again</button></section>';
        } finally {
            loading = false;
        }
    }

    function metric(label, value, note) {
        return '<article class="insight-metric"><span>' + esc(label) + '</span><strong>' + esc(value) + '</strong><small>' + esc(note) + '</small></article>';
    }

    function empty(message) {
        return '<p class="insight-empty">' + esc(message) + '</p>';
    }

    function compare(current, previous, unit) {
        const difference = Number(current) - Number(previous);
        if (!Number.isFinite(difference) || (!current && !previous)) return 'No comparison data yet.';
        const direction = difference > 0 ? 'up' : difference < 0 ? 'down' : 'unchanged';
        const sign = difference > 0 ? '+' : '';
        return `${sign}${difference} ${unit} vs previous period (${direction}).`;
    }

    function trendChart() {
        const rows = data.trend || [];
        if (!rows.length) return empty('No historical records in this range.');
        const maxFocus = Math.max(1, ...rows.map(row => Number(row.focus_seconds) || 0));
        return '<div class="insight-chart">' + rows.map(row => {
            const focus = Number(row.focus_seconds) || 0;
            const score = row.execution_score === null ? null : Number(row.execution_score);
            const width = Math.min(100, focus / maxFocus * 100);
            return '<div class="insight-chart-row" title="' + esc(row.label) + ': ' + esc(duration(focus)) + '; execution ' + (score === null ? 'not scored' : esc(score + '%')) + '">' +
                '<span>' + esc(row.label) + '</span><div class="insight-trend-bars"><div class="insight-bar-track"><div class="insight-bar" style="width:' + width + '%"></div></div><div class="insight-bar-track"><div class="insight-bar score" style="width:' + (score === null ? 0 : Math.min(100, Math.max(0, score))) + '%"></div></div></div>' +
                '<span class="insight-chart-value">' + esc(score === null ? '—' : `${Math.round(score)}%`) + '</span></div>';
        }).join('') + '</div><div class="insight-legend"><span><i></i>Focus time</span><span><i class="score-dot"></i>Completed on plan date</span></div><p class="insight-note">Execution score is the share of scheduled tasks with a completion record on their planned date. No scheduled tasks means no score.</p>';
    }

    function projectList(projects, detailed = false) {
        if (!projects.length) return empty('No project records to show for this period.');
        const maxTime = Math.max(1, ...projects.map(project => Number(project.actual_seconds) || 0));
        return '<div class="insight-list">' + projects.map(project => {
            const seconds = Number(project.actual_seconds) || 0;
            const income = (project.money || []).reduce((sum, item) => sum + Number(item.income_minor || 0), 0);
            const costs = (project.money || []).reduce((sum, item) => sum + Number(item.expense_minor || 0), 0);
            const breakdown = `${duration(seconds)} actual (${duration(project.focus_seconds)} focus · ${duration(project.manual_seconds)} manual)${project.planned_minutes ? ` · ${project.planned_minutes}m estimated` : ''} · ${project.completed_tasks} completed · ${project.achieved_milestones} milestones`;
            const moneyText = (project.money || []).map(item => `${amount(item.income_minor, item.currency)} in · ${amount(item.expense_minor, item.currency)} out`).join(' / ');
            return '<div class="insight-row"><div><button type="button" data-insight-project="' + project.id + '">' + esc(project.name) + '</button>' +
                '<small>' + esc(project.commitment_type === 'side_quest' ? 'Side quest' : 'Core') + ' · ' + esc(breakdown) + '</small>' +
                (detailed && moneyText ? '<small>' + esc(moneyText) + '</small>' : '') +
                (detailed ? '<div class="insight-bar-track"><div class="insight-bar" style="width:' + Math.min(100, seconds / maxTime * 100) + '%"></div></div>' : '') +
                '</div><span class="insight-pill">' + (income || costs ? esc((project.money || []).map(item => item.currency).join(', ')) : 'No money record') + '</span></div>';
        }).join('') +         '</div><p class="insight-note">Project actuals combine focus intervals and separate manual time logs. Planned minutes use task estimates; financial totals stay separated by currency.</p>';
    }

    function goalList() {
        if (!data.goals.length) return empty('No active or paused goals are recorded.');
        return '<div class="insight-list">' + data.goals.map(goal => '<div class="insight-row"><div><strong>' + esc(goal.title) + '</strong><small>' +
            esc(goal.status) + (goal.deadline ? ' · Target ' + esc(dateLabel(goal.deadline)) : '') + ' · ' + esc(goal.pending_milestones) + ' pending milestones</small></div>' +
            '<span class="insight-pill">' + esc(goal.period_milestones) + ' verified this period</span></div>').join('') +
            '</div><p class="insight-note">Progress counts milestones explicitly marked achieved; time spent and task completion do not count as goal outcomes.</p>';
    }

    function skillList() {
        const rows = data.skills || [];
        if (!rows.length) return empty('No skill records are available.');
        return '<div class="insight-list">' + rows.map(skill => '<div class="insight-row"><div><button type="button" data-insight-skill="' + skill.id + '">' + esc(skill.name) + '</button>' +
            '<small>' + esc(skill.mastery_level) + (skill.importance_rating ? ' · Importance ' + esc(skill.importance_rating) + '/10' : '') +
            ' · ' + esc(skill.assessments) + ' assessments</small></div><span class="insight-outcome">' +
            esc(duration(Number(skill.practice_minutes) * 60)) + '<small>' + esc(compare(Math.round(Number(skill.practice_minutes) / 60), Math.round(Number(skill.previous_practice_minutes) / 60), 'hours')) + '</small></span></div>').join('') +
            '</div><p class="insight-note">Practice minutes come from verified skill evidence. XP is shown as recorded activity, not proof of mastery.</p>';
    }

    function financeList() {
        const currencies = data.finance.currencies || [];
        const debt = data.finance.debt_payments || [];
        if (!currencies.length && !debt.length) return empty('No posted financial transactions or debt payments in this period.');
        return '<div class="insight-list">' + currencies.map(row => '<div class="insight-finance-line"><strong>' + esc(row.currency) +
            '</strong><span>Received ' + esc(amount(row.income_minor, row.currency)) + ' · Spent ' + esc(amount(row.expense_minor, row.currency)) +
            '<small>Prev. received ' + esc(amount(row.previous_income_minor, row.currency)) + ' · spent ' + esc(amount(row.previous_expense_minor, row.currency)) +
            ' · ' + esc(row.transaction_count) + ' transactions</small></span></div>').join('') +
            debt.map(row => '<div class="insight-finance-line"><strong>' + esc(row.currency) + ' debt reduction</strong><span>' + esc(amount(row.principal_repaid_minor, row.currency)) + ' principal repaid<small>Previous period: ' + esc(amount(row.previous_principal_repaid_minor, row.currency)) + '</small></span></div>').join('') +
            '</div><p class="insight-note">Only posted revenue/expense records and unreversed principal payments are included. Transfers, forecasts and different currencies are not combined.</p>';
    }

    function evidenceList() {
        const rows = data.evidence || [];
        if (!rows.length) return empty('No linked task, time, milestone, skill, or transaction evidence in this period.');
        return '<div class="insight-records">' + rows.map(item => {
            const label = `${item.type}: ${item.title}`;
            const action = item.type === 'task' ? 'data-insight-task="' + item.id + '"' :
                ['focus', 'time_log'].includes(item.type) ? (item.task_id ? 'data-insight-task="' + item.task_id + '"' : item.project_id ? 'data-insight-project="' + item.project_id + '"' : 'data-insight-finance="1"') :
                    item.type === 'milestone' ? (item.project_id ? 'data-insight-project="' + item.project_id + '"' : 'data-insight-goal="' + item.goal_id + '"') :
                        item.type === 'skill' ? 'data-insight-skill="' + item.id + '"' :
                            item.project_id ? 'data-insight-project="' + item.project_id + '"' : 'data-insight-finance="1"';
            return '<button type="button" ' + action + ' title="' + esc(item.happened_at ? dateLabel(item.happened_at.slice(0, 10)) : '') + '">' + esc(label) + '</button>';
        }).join('') + '</div>';
    }

    function reviewHtml() {
        if (!review) return empty('Generate a review to see evidence-based observations and a suggested adjustment.');
        const linked = esc(review).replace(/\[(task|focus|time|milestone|transaction|skill):(\d+)\]/g, (match, type, id) => {
            const item = (data.evidence || []).find(row => row.type === (type === 'time' ? 'time_log' : type) && String(row.id) === id);
            const action = type === 'task' ? `data-insight-task="${id}"` :
                type === 'focus' ? item?.task_id ? `data-insight-task="${item.task_id}"` : item?.project_id ? `data-insight-project="${item.project_id}"` : 'data-insight-finance="1"' :
                    type === 'time' ? item?.task_id ? `data-insight-task="${item.task_id}"` : item?.project_id ? `data-insight-project="${item.project_id}"` : 'data-insight-finance="1"' :
                    type === 'milestone' ? item?.project_id ? `data-insight-project="${item.project_id}"` : `data-insight-goal="${item?.goal_id || 0}"` :
                        type === 'skill' ? `data-insight-skill="${id}"` :
                            item?.project_id ? `data-insight-project="${item.project_id}"` : 'data-insight-finance="1"';
            return '<button type="button" class="insight-link" ' + action + '>[' + type + ':' + id + ']</button>';
        });
        return '<div class="insight-analysis">' + linked.replace(/\n/g, '<br>') + '</div><p class="insight-note">Private, rule-based review generated in your browser from the records above. Personal analytics are not sent to an AI provider.</p>';
    }

    function viewBody() {
        if (activeView === 'goals') return '<section class="panel insights-panel"><div class="section-heading"><h2>Goal progress</h2></div>' + goalList() + '</section>';
        if (activeView === 'projects') return '<section class="panel insights-panel"><div class="section-heading"><h2>Project resource allocation</h2></div>' + projectList(data.projects, true) + '</section>';
        if (activeView === 'skills') return '<section class="panel insights-panel"><div class="section-heading"><h2>Practice and assessed growth</h2></div>' + skillList() + '</section>';
        if (activeView === 'finance') return '<section class="panel insights-panel"><div class="section-heading"><h2>Actual money and debt reduction</h2></div>' + financeList() + '</section>';
        return '<div class="insights-columns"><section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Execution trend</p><h2>Planned vs completed</h2></div></div>' + trendChart() + '</section>' +
            '<section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Resource allocation</p><h2>Where your time went</h2></div></div>' + projectList(data.projects.slice(0, 7)) + '</section>' +
            '<section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Outcomes</p><h2>Goal movement</h2></div></div>' + goalList() + '</section>' +
            '<section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Effort</p><h2>Skills practice</h2></div></div>' + skillList() + '</section>' +
            '<section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Finance</p><h2>Money and debt</h2></div></div>' + financeList() + '</section>' +
            '<section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Evidence</p><h2>Records behind the numbers</h2></div></div>' + evidenceList() + '</section></div>';
    }

    function render() {
        if (!data) return;
        const metrics = data.metrics;
        q('#insights-range').textContent = `${dateLabel(data.period.from)} – ${dateLabel(data.period.to)}`;
        q('#insights-content').innerHTML =
            '<div class="insights-metrics">' +
            metric('Focus time', duration(metrics.focus_seconds), 'Actual focus intervals · ' + compare(Math.round(metrics.focus_seconds / 360) / 10, Math.round(metrics.previous_focus_seconds / 360) / 10, 'hours')) +
            metric('Tasks Slayed', metrics.tasks_completed, compare(metrics.tasks_completed, metrics.previous_tasks_completed, 'tasks')) +
            metric('Execution Score', metrics.execution_score === null ? '—' : metrics.execution_score + '%', metrics.tasks_planned ? `${metrics.planned_completed} of ${metrics.tasks_planned} scheduled tasks completed on their planned date · previous ${metrics.previous_execution_score === null ? 'not scored' : metrics.previous_execution_score + '%'}` : 'No scheduled tasks to score') +
            metric('Goal Progress', metrics.achieved_milestones, `${metrics.completed_projects} delivered projects · ${metrics.active_goals} active or paused goals · ` + compare(metrics.achieved_milestones, metrics.previous_achieved_milestones, 'milestones')) +
            '</div><div class="insight-actions"><button type="button" class="primary insight-review-button" data-insights-review>Build evidence review</button></div>' +
            '<section class="panel insights-panel"><div class="section-heading"><div><p class="eyebrow">Flox analysis</p><h2>' + esc(data.period.label) + ' review</h2></div></div>' + reviewHtml() + '</section>' +
            '<nav class="insight-tabs" aria-label="Insights breakdown">' + [['overview', 'Overview'], ['goals', 'Goals'], ['projects', 'Projects'], ['skills', 'Skills'], ['finance', 'Finance']].map(([key, title]) => '<button type="button" data-insight-view="' + key + '" class="' + (activeView === key ? 'active' : '') + '">' + title + '</button>').join('') + '</nav>' +
            '<div class="insights-breakdown">' + viewBody() + '</div>';
    }

    function generateReview() {
        const metrics = data.metrics;
        const evidence = data.evidence || [];
        const lines = [];
        const record = (types, predicate = () => true) => evidence.find(item => types.includes(item.type) && predicate(item));
        const cite = item => item ? ` [${item.type === 'time_log' ? 'time' : item.type}:${item.id}]` : '';
        const bestProject = data.projects.find(project => project.actual_seconds > 0 && project.completed_tasks === 0 && project.achieved_milestones === 0 &&
            !(project.money || []).some(row => Number(row.income_minor) > 0));
        const highPrioritySkill = data.skills.find(skill => Number(skill.importance_rating) >= 8 && Number(skill.practice_minutes) === 0);
        const currentRevenue = (data.finance.currencies || []).reduce((sum, row) => sum + Number(row.income_minor || 0), 0);
        const currentSpend = (data.finance.currencies || []).reduce((sum, row) => sum + Number(row.expense_minor || 0), 0);
        const focusRecord = record(['focus', 'time_log']);
        const milestoneRecord = record(['milestone']);
        const taskRecord = record(['task']);
        const revenueRecord = record(['transaction'], item => item.transaction_type === 'revenue');
        const expenseRecord = record(['transaction'], item => ['expense', 'interest_expense'].includes(item.transaction_type));

        if (metrics.execution_score !== null && metrics.previous_execution_score !== null && metrics.execution_score > metrics.previous_execution_score) {
            lines.push('Strongest improvement: Execution rose from ' + metrics.previous_execution_score + '% to ' + metrics.execution_score + ' on tasks completed on their planned date.' + cite(taskRecord));
        } else if (metrics.achieved_milestones > metrics.previous_achieved_milestones && milestoneRecord) {
            lines.push('Strongest improvement: ' + metrics.achieved_milestones + ' verified milestone(s) were achieved, more than the previous period.' + cite(milestoneRecord));
        } else if (metrics.focus_seconds > metrics.previous_focus_seconds && focusRecord) {
            lines.push('Strongest improvement: Logged focus time increased to ' + duration(metrics.focus_seconds) + ' from ' + duration(metrics.previous_focus_seconds) + '.' + cite(focusRecord));
        } else if (metrics.tasks_completed > metrics.previous_tasks_completed && taskRecord) {
            lines.push('Strongest improvement: You completed more tasks (' + metrics.tasks_completed + ') than in the previous period (' + metrics.previous_tasks_completed + ').' + cite(taskRecord));
        } else {
            lines.push('Strongest improvement: No improvement is established by the available period-over-period records.');
        }

        if (bestProject) {
            const projectRecord = record(['focus', 'time_log'], item => Number(item.project_id) === Number(bestProject.id));
            lines.push('Biggest concern: ' + bestProject.name + ' used ' + duration(bestProject.actual_seconds) + ' of recorded time but has no task completions, achieved milestones, or recorded revenue in this period.' + cite(projectRecord));
            lines.push('Recommended adjustment: Review ' + bestProject.name + ' in Projects and decide whether its next period allocation still matches its priority.' + cite(projectRecord));
        } else if (highPrioritySkill) {
            lines.push('Biggest concern: ' + highPrioritySkill.name + ' is rated importance ' + highPrioritySkill.importance_rating + '/10 but has no verified practice this period.' + cite({ type: 'skill', id: highPrioritySkill.id }));
            lines.push('Recommended adjustment: Schedule a deliberate practice session for ' + highPrioritySkill.name + ' or revise its importance rating.' + cite({ type: 'skill', id: highPrioritySkill.id }));
        } else if (currentSpend > currentRevenue && expenseRecord) {
            lines.push('Biggest concern: Recorded spending exceeded recorded revenue this period; this compares posted amounts only and does not include forecasts.' + cite(expenseRecord));
            lines.push('Recommended adjustment: Review the posted transactions in Finance before changing next period’s spending.' + cite(expenseRecord));
        } else {
            lines.push('Biggest concern: No clear concern is supported by this period’s available records.');
            lines.push('Recommended adjustment: Keep recording planned work, actual time, and verified outcomes to make the next comparison more useful.' + cite(revenueRecord || taskRecord || milestoneRecord));
        }
        review = lines.join('\n\n');
        render();
    }

    document.addEventListener('change', event => {
        if (event.target.id === 'insights-period') loadInsights();
    });
    document.addEventListener('click', event => {
        const view = event.target.closest('[data-insight-view]');
        if (view) {
            activeView = view.dataset.insightView;
            render();
        } else if (event.target.closest('[data-insights-review]')) {
            generateReview();
        } else if (event.target.closest('[data-insights-retry]')) {
            loadInsights();
        } else if (event.target.closest('[data-insight-project]')) {
            openProject(Number(event.target.closest('[data-insight-project]').dataset.insightProject));
        } else if (event.target.closest('[data-insight-task]')) {
            renderTaskDetail(Number(event.target.closest('[data-insight-task]').dataset.insightTask));
        } else if (event.target.closest('[data-insight-skill]')) {
            openSkillDetail(Number(event.target.closest('[data-insight-skill]').dataset.insightSkill));
        } else if (event.target.closest('[data-insight-goal]')) {
            route('goals');
        } else if (event.target.closest('[data-insight-finance]')) {
            route('finance');
        }
    });

    window.loadInsights = loadInsights;
    if (location.hash === '#insights') loadInsights();
})();
