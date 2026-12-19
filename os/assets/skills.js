(function () {
    let skillsData = null;
    let skillDetail = null;
    let activeSkillId = 0;
    let loading = false;
    let currentKind = 'skill';
    let currentIdempotencyKey = '';

    const q = (s, r = document) => r.querySelector(s);
    const fmtMins = mins => {
        mins = Math.max(0, Math.floor(Number(mins) || 0));
        if (mins === 0) return '0m';
        if (mins < 60) return mins + 'm';
        const h = Math.floor(mins / 60), m = mins % 60;
        return h + 'h' + (m ? ' ' + m + 'm' : '');
    };
    const fmtDate = v => v ? new Date(v.replace(' ', 'T') + (v.includes('T') || v.length > 10 ? '+01:00' : 'T12:00:00+01:00')).toLocaleDateString([], { dateStyle: 'medium' }) : 'Not set';
    const fmtDateTime = v => v ? new Date(v.replace(' ', 'T') + '+01:00').toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }) : 'Not recorded';
    const localNowInput = () => {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        return now.toISOString().slice(0, 16);
    };

    const LEVELS = [
        ['unassessed', 'Unassessed'],
        ['exploring', 'Exploring'],
        ['developing', 'Developing'],
        ['practicing', 'Practicing'],
        ['proficient', 'Proficient'],
        ['advanced', 'Advanced'],
        ['expert', 'Expert'],
    ];

    function levelOptions(selected, includeUnassessed = true) {
        return LEVELS
            .filter(([k]) => includeUnassessed || k !== 'unassessed')
            .map(([k, label]) => '<option value="' + k + '" ' + (k === selected ? 'selected' : '') + '>' + esc(label) + '</option>')
            .join('');
    }

    function ensureDialog() {
        if (q('#skills-dialog')) return;
        document.body.insertAdjacentHTML(
            'beforeend',
            '<dialog id="skills-dialog" class="skills-dialog">' +
                '<form id="skills-form">' +
                    '<div class="dialog-head">' +
                        '<div><p class="eyebrow" id="skills-form-eyebrow">Verified progression</p><h2 id="skills-form-title">Skill</h2></div>' +
                        '<button type="button" class="icon-button" data-close-dialog aria-label="Close">×</button>' +
                    '</div>' +
                    '<div id="skills-form-fields"></div>' +
                    '<p class="form-error modal-error" id="skills-form-error" role="alert"></p>' +
                    '<div class="dialog-actions"><span id="skills-form-hint">XP and competence remain distinct.</span><button class="primary" id="skills-form-save">Save</button></div>' +
                '</form>' +
            '</dialog>'
        );
        q('#skills-form').addEventListener('submit', submitSkillsForm);
        q('#skills-form').addEventListener('change', e => {
            if (e.target.name === 'focus_session_id' && skillsData) {
                const sid = Number(e.target.value || 0);
                const sess = (skillsData.unallocated_sessions || []).find(x => +x.id === sid);
                const minInput = q('#skills-form input[name="minutes"]');
                const titleInput = q('#skills-form input[name="title"]');
                if (sess && minInput) {
                    minInput.max = String(sess.remaining_minutes);
                    minInput.value = String(sess.remaining_minutes);
                    if (titleInput && !titleInput.value.trim()) {
                        titleInput.value = 'Focused practice: ' + sess.task_title;
                    }
                } else if (minInput) {
                    minInput.max = '1440';
                }
            }
        });
    }

    async function loadSkills() {
        if (loading) return;
        loading = true;
        try {
            const period = q('#skills-period')?.value || 'month';
            const status = q('#skills-status')?.value || 'active';
            skillsData = await apiGet('skills-bootstrap', { period, status });
            if (activeSkillId) {
                skillDetail = await apiGet('skill-detail', { id: activeSkillId });
                renderSkillDetailView();
            } else {
                renderSkillsOverview();
            }
        } catch (e) {
            const target = q('#skills-content');
            if (target) target.innerHTML = '<div class="panel empty-inline"><strong>Could not load skills</strong><p>' + esc(e.message) + '</p></div>';
        } finally {
            loading = false;
        }
    }

    async function openSkillDetail(skillId) {
        activeSkillId = Number(skillId) || 0;
        if (!activeSkillId) {
            skillDetail = null;
            renderSkillsOverview();
            return;
        }
        if (state.route !== 'skills') route('skills');
        const target = q('#skills-content');
        if (target) target.innerHTML = '<div class="panel"><p>Loading skill progression and evidence…</p></div>';
        try {
            if (!skillsData) {
                skillsData = await apiGet('skills-bootstrap', {
                    period: q('#skills-period')?.value || 'month',
                    status: q('#skills-status')?.value || 'active',
                });
            }
            skillDetail = await apiGet('skill-detail', { id: activeSkillId });
            renderSkillDetailView();
        } catch (e) {
            activeSkillId = 0;
            skillDetail = null;
            toast(e.message);
            renderSkillsOverview();
        }
    }

    window.loadSkills = loadSkills;
    window.openSkillDetail = openSkillDetail;

    function nextXpMilestone(xp) {
        const tiers = [25, 50, 100, 200, 400, 800, 1500, 3000];
        for (const t of tiers) {
            if (xp < t) return t;
        }
        return Math.ceil((xp + 1) / 1000) * 1000;
    }

    function renderSkillsOverview() {
        const container = q('#skills-content');
        if (!container || !skillsData) return;
        const headControls = q('#skills-head-controls');
        if (headControls) headControls.hidden = false;

        const m = skillsData.metrics;
        const metricCard = (label, value, sub) =>
            '<article class="skills-metric"><span>' + esc(label) + '</span><strong>' + esc(value) + '</strong>' + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</article>';

        const unallocated = skillsData.unallocated_sessions || [];
        const focusBanner = unallocated.length && skillsData.skills.length
            ? '<section class="skills-focus-banner">' +
                '<div class="skills-focus-banner-head">' +
                    '<div><strong>Unallocated focus sessions</strong><p class="skill-why">Attribute verified focus minutes to skills without double-counting session time.</p></div>' +
                '</div>' +
                '<div class="skills-focus-banner-list">' +
                    unallocated.slice(0, 5).map(s =>
                        '<button type="button" class="skills-session-chip" data-skills-dialog="practice" data-session-id="' + s.id + '">' +
                            '<strong>' + esc(s.task_title) + '</strong>' +
                            '<span>' + esc(s.remaining_minutes) + 'm unallocated</span>' +
                        '</button>'
                    ).join('') +
                '</div>' +
              '</section>'
            : '';

        const items = skillsData.skills || [];
        const gridHtml = items.length
            ? '<div class="skills-grid">' + items.map(s => {
                const milestone = nextXpMilestone(s.total_xp);
                const pct = Math.min(100, Math.max(0, Math.round((Math.max(0, s.total_xp) / milestone) * 100)));
                const goalTags = (s.goals || []).map(g => '<span class="skill-link-tag">◎ ' + esc(g.title) + '</span>').join('');
                const projTags = (s.projects || []).map(p => '<span class="skill-link-tag">▦ ' + esc(p.name) + '</span>').join('');
                const pillClass = s.review_due ? 'review-due' : (s.mastery_level !== 'unassessed' ? 'assessed' : '');
                return '<article class="skill-card">' +
                    '<div class="skill-card-top">' +
                        '<button type="button" class="skill-card-title-btn" data-open-skill="' + s.id + '">' +
                            '<span class="eyebrow">' + esc(s.category || 'General skill') + (s.status !== 'active' ? ' · ' + esc(s.status) : '') + '</span>' +
                            '<h3>' + esc(s.name) + '</h3>' +
                        '</button>' +
                        '<div class="skill-badges">' +
                            '<span class="mastery-pill ' + pillClass + '" title="Assessed competence level">' + esc(s.mastery_label) + ' → ' + esc(s.target_label) + '</span>' +
                            (s.importance_rating ? '<span class="mastery-pill" title="Owner-rated importance">Importance ' + esc(s.importance_rating) + '/10</span>' : '') +
                        '</div>' +
                    '</div>' +
                    (s.why ? '<p class="skill-why">' + esc(s.why) + '</p>' : '') +
                    ((goalTags || projTags) ? '<div class="skill-links-row">' + goalTags + projTags + '</div>' : '') +
                    '<div class="skill-stats-row">' +
                        '<div><span>Period practice</span><strong>' + fmtMins(s.period_minutes) + '</strong></div>' +
                        '<div><span>Total XP</span><strong>' + esc(s.total_xp) + ' XP</strong></div>' +
                        '<div><span>Evidence</span><strong>' + esc(s.evidence_count) + '</strong></div>' +
                        '<div><span>Self-assessed baseline</span><strong>' + esc(s.starting_label || 'Unassessed') + '</strong></div>' +
                    '</div>' +
                    '<div class="skill-xp-track">' +
                        '<div class="skill-xp-track-label"><span>Practice volume (' + (s.period_xp >= 0 ? '+' : '') + esc(s.period_xp) + ' XP this period)</span><span>' + esc(s.total_xp) + ' / ' + milestone + ' XP</span></div>' +
                        '<div class="bar"><i style="width:' + pct + '%"></i></div>' +
                    '</div>' +
                    '<div class="skill-card-foot">' +
                        '<small>' + (s.next_review_at ? ('Next review ' + fmtDate(s.next_review_at) + (s.review_due ? ' · Due' : '')) : (s.mastery_level === 'unassessed' ? 'Baseline assessment pending' : 'No review date set')) + '</small>' +
                        '<div class="skill-card-actions">' +
                            '<button type="button" class="secondary" data-skills-dialog="practice" data-skill-id="' + s.id + '">Log practice</button>' +
                            '<button type="button" class="secondary" data-skills-dialog="deliverable" data-skill-id="' + s.id + '">Deliverable</button>' +
                            '<button type="button" class="secondary" data-skills-dialog="assessment" data-skill-id="' + s.id + '">Assess</button>' +
                            '<button type="button" class="text-button" data-open-skill="' + s.id + '">Open →</button>' +
                        '</div>' +
                    '</div>' +
                '</article>';
            }).join('') + '</div>'
            : '<div class="empty-state">' +
                '<div class="empty-icon">↗</div>' +
                '<h2>No skills tracked yet</h2>' +
                '<p>Define deliberate capabilities tied to your life goals and projects. Flox separates practice XP from assessment-backed mastery.</p>' +
                '<div style="margin-top:18px"><button type="button" class="primary" data-skills-dialog="skill">+ Create your first skill</button></div>' +
              '</div>';

        container.innerHTML =
            '<div class="skills-metrics">' +
                metricCard('Active skills', m.active_skills, m.assessed_skills + ' assessed') +
                metricCard('Practice time', fmtMins(m.period_minutes), 'Verified in period') +
                metricCard('Period XP', (m.period_xp >= 0 ? '+' : '') + m.period_xp + ' XP', 'Ledger net XP') +
                metricCard('Verified evidence', m.total_evidence, 'Logs, deliverables & rubrics') +
                metricCard('Reviews due', m.reviews_due, 'Unassessed or due today') +
            '</div>' +
            focusBanner +
            gridHtml;
    }

    function renderSkillDetailView() {
        const container = q('#skills-content');
        if (!container || !skillDetail) return;
        const headControls = q('#skills-head-controls');
        if (headControls) headControls.hidden = true;

        const d = skillDetail;
        const s = d.skill;
        const series = d.practice_series || [];
        const maxMins = Math.max(30, ...series.map(w => +w.minutes || 0));

        const chartCols = series.map(w => {
            const mins = +w.minutes || 0;
            const hPct = mins > 0 ? Math.max(6, Math.round((mins / maxMins) * 100)) : 0;
            return '<div class="skill-chart-col" title="Week of ' + esc(w.week_start) + ': ' + fmtMins(mins) + '">' +
                '<span class="skill-chart-val">' + (mins ? fmtMins(mins) : '0m') + '</span>' +
                '<div class="skill-chart-bar-wrap"><div class="skill-chart-bar ' + (mins === 0 ? 'zero' : '') + '" style="height:' + hPct + '%"></div></div>' +
                '<span class="skill-chart-label">' + esc(w.label) + '</span>' +
            '</div>';
        }).join('');

        const goalBadges = (d.goals || []).map(g => '<span class="skill-link-tag">◎ ' + esc(g.title) + ' (' + esc(g.status) + ')</span>').join('');
        const projectBadges = (d.projects || []).map(p => '<button type="button" class="skill-link-tag" style="border:0;cursor:pointer" data-skill-open-project="' + p.id + '">▦ ' + esc(p.name) + '</button>').join('');

        const taskRows = (d.tasks || []).length
            ? d.tasks.map(t =>
                '<article class="skill-record">' +
                    '<div class="skill-record-head">' +
                        '<div><strong>' + esc(t.title) + '</strong> <small>· ' + esc(t.project_name) + '</small></div>' +
                        '<span class="status-pill">' + esc(t.xp_allocation_percent) + '% XP · ' + esc(t.difficulty_level) + ' · ' + esc(t.status) + '</span>' +
                    '</div>' +
                    '<div class="skill-card-actions">' +
                        (t.status !== 'done' ? '<button type="button" class="secondary" data-focus-task="' + t.id + '">Focus</button>' : '') +
                        '<button type="button" class="text-button" data-open-task="' + t.id + '">Open task</button>' +
                    '</div>' +
                '</article>'
            ).join('')
            : '<p class="muted">No practice tasks linked yet. Link this skill when creating or editing a task.</p>';

        const evidenceRows = (d.evidence || []).length
            ? d.evidence.map(ev =>
                '<article class="skill-record">' +
                    '<div class="skill-record-head">' +
                        '<strong>' + esc(ev.title) + '</strong>' +
                        '<span class="status-pill">' + esc(ev.evidence_type.replaceAll('_', ' ')) + (ev.rubric_grade ? ' · ' + esc(ev.rubric_grade) : '') + (+ev.practice_minutes ? ' · ' + fmtMins(ev.practice_minutes) : '') + '</span>' +
                    '</div>' +
                    (ev.summary ? '<p>' + esc(ev.summary) + '</p>' : '') +
                    '<small>' + fmtDateTime(ev.practiced_at) +
                        (ev.project_name ? ' · ' + esc(ev.project_name) : '') +
                        (ev.task_title ? ' / ' + esc(ev.task_title) : '') +
                        (ev.artifact_url ? ' · <a href="' + esc(ev.artifact_url) + '" target="_blank" rel="noopener noreferrer">Open artifact ↗</a>' : '') +
                    '</small>' +
                '</article>'
            ).join('')
            : '<p class="muted">No verified practice logs or deliverables recorded yet.</p>';

        const assessmentRows = (d.assessments || []).length
            ? d.assessments.map(a =>
                '<article class="skill-record">' +
                    '<div class="skill-record-head">' +
                        '<strong>' + esc(a.level_before_label) + ' → ' + esc(a.level_after_label) + '</strong>' +
                        '<span class="mastery-pill assessed">' + (a.rubric_grade ? esc(a.rubric_grade) + ' · ' : '') + (a.confidence ? 'Confidence ' + esc(a.confidence) + '/5' : 'Assessed') + '</span>' +
                    '</div>' +
                    (a.notes ? '<p>' + esc(a.notes) + '</p>' : '') +
                    (a.rubric?.criteria_met ? '<small><strong>Criteria met:</strong> ' + esc(a.rubric.criteria_met) + '</small>' : '') +
                    (a.rubric?.gaps_identified ? '<small><strong>Next gaps:</strong> ' + esc(a.rubric.gaps_identified) + '</small>' : '') +
                    '<small>' + fmtDateTime(a.assessed_at) +
                        (a.next_review_at ? ' · Next review ' + fmtDate(a.next_review_at) : '') +
                        (a.artifact_url ? ' · <a href="' + esc(a.artifact_url) + '" target="_blank" rel="noopener noreferrer">Evidence ↗</a>' : '') +
                    '</small>' +
                '</article>'
            ).join('')
            : '<p class="muted">Mastery has not been formally assessed yet. Record an assessment when you have concrete competence evidence.</p>';

        const xpRows = (d.xp_events || []).length
            ? d.xp_events.map(x => {
                const xp = Number(x.xp) || 0;
                const canReverse = x.event_type === 'award' && !+x.is_reversed && x.source_kind !== 'task_completion';
                return '<tr>' +
                    '<td>' + fmtDateTime(x.occurred_at) + '</td>' +
                    '<td><strong>' + esc(x.note || x.source_kind.replaceAll('_', ' ')) + '</strong><br><small>' + esc(x.source_kind.replaceAll('_', ' ')) + ' · policy v' + esc(x.policy_version) + (+x.minutes ? ' · ' + fmtMins(x.minutes) : '') + (+x.daily_cap_override ? ' · cap override' : '') + '</small></td>' +
                    '<td><span class="xp-delta ' + (xp >= 0 ? 'positive' : 'negative') + '">' + (xp >= 0 ? '+' : '') + xp + ' XP</span>' +
                        (+x.is_reversed ? '<br><small>Reversed</small>' : (canReverse ? '<br><button type="button" class="text-button" data-skill-reverse="' + x.id + '">Reverse</button>' : '')) +
                    '</td>' +
                '</tr>';
            }).join('')
            : '<tr><td colspan="3" class="muted">No XP ledger entries recorded yet.</td></tr>';

        const policyRows = (d.policies || []).map(p =>
            '<div class="skill-record"><div class="skill-record-head"><strong>Policy v' + esc(p.version_no) + '</strong><span>' + esc(p.xp_per_10_minutes) + ' XP / 10m · Daily cap ' + esc(p.daily_xp_cap) + ' XP</span></div><small>' + esc(p.reason || 'Policy snapshot') + ' · ' + fmtDateTime(p.created_at) + '</small></div>'
        ).join('');

        container.innerHTML =
            '<div class="skill-detail-head">' +
                '<div><button type="button" class="text-button" data-skills-back>← All skills</button></div>' +
                '<div class="skill-detail-title-row">' +
                    '<div>' +
                        '<p class="eyebrow">' + esc(s.category || 'Skill') + ' · ' + esc(s.status) + '</p>' +
                        '<h2>' + esc(s.name) + '</h2>' +
                        '<p class="skill-why">' + esc(s.why || 'No purpose statement recorded yet.') + '</p>' +
                    '</div>' +
                    '<div class="head-actions" style="flex-wrap:wrap">' +
                        '<button type="button" class="primary" data-skills-dialog="practice" data-skill-id="' + s.id + '">+ Log practice</button>' +
                        '<button type="button" class="secondary" data-skills-dialog="deliverable" data-skill-id="' + s.id + '">+ Deliverable</button>' +
                        '<button type="button" class="secondary" data-skills-dialog="assessment" data-skill-id="' + s.id + '">Record assessment</button>' +
                        '<button type="button" class="secondary" data-skill-remind="' + s.id + '">Remind me</button>' +
                        '<button type="button" class="secondary" data-skills-dialog="edit-skill" data-skill-id="' + s.id + '">Edit skill</button>' +
                    '</div>' +
                '</div>' +
                ((goalBadges || projectBadges) ? '<div class="skill-links-row">' + goalBadges + projectBadges + '</div>' : '') +
            '</div>' +
            '<div class="skills-metrics">' +
                '<article class="skills-metric"><span>Assessed mastery</span><strong>' + esc(s.mastery_label) + '</strong><small>Target: ' + esc(s.target_label) + ' (started ' + esc(s.starting_label) + ')</small></article>' +
                '<article class="skills-metric"><span>Total verified practice</span><strong>' + fmtMins(s.total_minutes) + '</strong><small>' + (s.last_practiced_at ? 'Last ' + fmtDate(s.last_practiced_at) : 'Not practiced yet') + '</small></article>' +
                '<article class="skills-metric"><span>Practice XP ledger</span><strong>' + esc(s.total_xp) + ' XP</strong><small>Today: ' + esc(s.earned_today_xp) + ' / ' + esc(s.daily_xp_cap) + ' practice XP cap</small></article>' +
                '<article class="skills-metric"><span>Confidence</span><strong>' + (s.confidence ? esc(s.confidence) + ' / 5' : 'Unrated') + '</strong><small>Owner self-calibration</small></article>' +
                '<article class="skills-metric"><span>Next review</span><strong>' + fmtDate(s.next_review_at) + '</strong><small>Policy v' + esc(s.policy_version) + ' · ' + esc(s.xp_per_10_minutes) + ' XP/10m</small></article>' +
            '</div>' +
            '<div class="skill-detail-layout">' +
                '<div class="skill-detail-main">' +
                    '<section class="panel">' +
                        '<div class="section-heading"><div><p class="eyebrow">Effort over time</p><h2>Verified practice · 8 weeks</h2></div><small class="muted">Minutes per week (baseline 0m)</small></div>' +
                        '<div class="skill-chart" role="img" aria-label="Eight week verified practice minutes bar chart">' + chartCols + '</div>' +
                    '</section>' +
                    '<section class="panel">' +
                        '<div class="section-heading"><div><p class="eyebrow">Deliberate structure</p><h2>Practice plan & competency rubric</h2></div><button type="button" class="text-button" data-skills-dialog="edit-skill" data-skill-id="' + s.id + '">Edit</button></div>' +
                        '<div class="skill-rubric-grid">' +
                            '<div class="skill-rubric-box"><h3>Practice plan</h3><p>' + esc(s.practice_plan || 'Define how you practice deliberately and what counts as verified reps.') + '</p></div>' +
                            '<div class="skill-rubric-box"><h3>Evaluation rubric</h3><p>' + esc(s.rubric_notes || 'Define objective criteria separating Practicing, Proficient, Advanced and Expert.') + '</p></div>' +
                        '</div>' +
                    '</section>' +
                    '<section class="panel">' +
                        '<div class="section-heading"><div><p class="eyebrow">Credible proof</p><h2>Verified evidence & deliverables</h2></div></div>' +
                        '<div class="skill-records">' + evidenceRows + '</div>' +
                    '</section>' +
                    '<section class="panel">' +
                        '<div class="section-heading"><div><p class="eyebrow">Authoritative ledger</p><h2>XP events</h2></div><small class="muted">Reversals preserve history</small></div>' +
                        '<div class="table-scroll"><table class="skills-table"><thead><tr><th>When</th><th>Source & policy</th><th>XP</th></tr></thead><tbody>' + xpRows + '</tbody></table></div>' +
                        (policyRows ? '<details style="margin-top:14px"><summary>XP formula policy history (' + d.policies.length + ')</summary><div class="skill-records">' + policyRows + '</div></details>' : '') +
                    '</section>' +
                '</div>' +
                '<aside class="skill-detail-side">' +
                    '<section class="panel">' +
                        '<div class="section-heading"><div><p class="eyebrow">Execution bridge</p><h2>Practice tasks</h2></div><button type="button" class="secondary" data-create-skill-task="' + s.id + '">+ New task</button></div>' +
                        '<div class="skill-records">' + taskRows + '</div>' +
                    '</section>' +
                    '<section class="panel">' +
                        '<div class="section-heading"><div><p class="eyebrow">Competence history</p><h2>Assessments</h2></div><button type="button" class="text-button" data-skills-dialog="assessment" data-skill-id="' + s.id + '">+ Assess</button></div>' +
                        '<div class="skill-records">' + assessmentRows + '</div>' +
                    '</section>' +
                '</aside>' +
            '</div>';
    }

    function openSkillsDialog(kind, opts = {}, trigger = document.activeElement) {
        ensureDialog();
        currentKind = kind;
        currentIdempotencyKey = crypto.randomUUID();
        const err = q('#skills-form-error');
        if (err) err.textContent = '';

        const field = (label, control) => '<label>' + label + control + '</label>';
        const skillsList = (skillsData?.skills || []).filter(x => x.status !== 'archived');
        const preSkillId = Number(opts.skillId || activeSkillId || skillsList[0]?.id || 0);
        const skillSelect = () => field(
            'Skill',
            '<select name="skill_id" required>' +
                skillsList.map(x => '<option value="' + x.id + '" ' + (+x.id === preSkillId ? 'selected' : '') + '>' + esc(x.name) + ' (' + esc(x.mastery_label) + ')</option>').join('') +
            '</select>'
        );
        const projectSelect = (selectedId = '') => field(
            'Project (optional)',
            '<select name="project_id"><option value="">None</option>' +
                (skillsData?.projects || []).map(p => '<option value="' + p.id + '" ' + (String(p.id) === String(selectedId) ? 'selected' : '') + '>' + esc(p.name) + '</option>').join('') +
            '</select>'
        );
        const taskSelect = () => field(
            'Task (optional)',
            '<select name="task_id"><option value="">None</option>' +
                (skillsData?.tasks || []).map(t => '<option value="' + t.id + '">' + esc(t.title) + '</option>').join('') +
            '</select>'
        );

        let html = '';
        if (kind === 'skill' || kind === 'edit-skill') {
            const editing = kind === 'edit-skill' && skillDetail && +skillDetail.skill.id === preSkillId ? skillDetail.skill : null;
            const linkedGoals = new Set((editing ? (skillDetail.goals || []) : []).map(g => +g.id));
            const linkedProjects = new Set((editing ? (skillDetail.projects || []) : []).map(p => +p.id));
            q('#skills-form-eyebrow').textContent = editing ? 'Skill definition & policy' : 'Deliberate capability';
            q('#skills-form-title').textContent = editing ? 'Edit ' + editing.name : 'New skill';
            q('#skills-form-hint').textContent = 'Mastery level changes only through recorded assessments.';

            const goalChecks = (skillsData?.goals || []).length
                ? '<div class="skills-checkbox-list">' + (skillsData.goals || []).map(g => '<label><input type="checkbox" name="goal_ids" value="' + g.id + '" ' + (linkedGoals.has(+g.id) ? 'checked' : '') + '><span>' + esc(g.title) + '</span></label>').join('') + '</div>'
                : '<p class="muted">No active goals yet.</p>';
            const projChecks = (skillsData?.projects || []).length
                ? '<div class="skills-checkbox-list">' + (skillsData.projects || []).map(p => '<label><input type="checkbox" name="project_ids" value="' + p.id + '" ' + (linkedProjects.has(+p.id) ? 'checked' : '') + '><span>' + esc(p.name) + '</span></label>').join('') + '</div>'
                : '<p class="muted">No projects available.</p>';

            html =
                (editing ? '<input type="hidden" name="id" value="' + editing.id + '">' : '') +
                '<div class="form-grid">' +
                    field('Skill name', '<input name="name" maxlength="120" required value="' + esc(editing?.name || '') + '" placeholder="e.g. Non-Destructive Testing (NDT)">') +
                    field('Category', '<input name="category" maxlength="80" value="' + esc(editing?.category || '') + '" placeholder="Engineering, Product, Finance…">') +
                '</div>' +
                field('Why this skill matters', '<textarea name="why" rows="2" maxlength="4000" placeholder="Outcome this capability unlocks…">' + esc(editing?.why || '') + '</textarea>') +
                '<div class="form-grid">' +
                    field('Starting baseline', '<select name="starting_level">' + levelOptions(editing?.starting_level || 'unassessed', true) + '</select>') +
                    field('Target mastery level', '<select name="target_level">' + levelOptions(editing?.target_level || 'proficient', false) + '</select>') +
                '</div>' +
                '<div class="form-grid">' +
                    field('Confidence (1–5)', '<select name="confidence"><option value="">Not rated</option>' + [1, 2, 3, 4, 5].map(n => '<option value="' + n + '" ' + (+editing?.confidence === n ? 'selected' : '') + '>' + n + ' / 5</option>').join('') + '</select>') +
                    field('Importance (1–10)', '<input type="number" name="importance_rating" min="1" max="10" value="' + esc(editing?.importance_rating || '') + '" placeholder="1–10">') +
                '</div>' +
                '<div class="form-grid">' +
                    field('Next assessment date', '<input type="date" name="next_review_at" value="' + esc(editing?.next_review_at || '') + '">') +
                    '<div></div>' +
                '</div>' +
                field('Deliberate practice plan', '<textarea name="practice_plan" rows="2" maxlength="4000" placeholder="Cadence, drills, reference material…">' + esc(editing?.practice_plan || '') + '</textarea>') +
                field('Evaluation rubric', '<textarea name="rubric_notes" rows="2" maxlength="4000" placeholder="What concrete proof demonstrates proficiency?">' + esc(editing?.rubric_notes || '') + '</textarea>') +
                '<div><span style="font-size:12px;color:var(--ink-2);display:block;margin-bottom:6px">Linked life goals</span>' + goalChecks + '</div>' +
                '<div><span style="font-size:12px;color:var(--ink-2);display:block;margin-bottom:6px">Linked projects</span>' + projChecks + '</div>' +
                '<details' + (editing ? '' : '') + '><summary>Versioned XP policy & lifecycle</summary><div style="display:grid;gap:10px;margin-top:10px">' +
                    '<div class="form-grid">' +
                        field('XP per 10 verified mins', '<input type="number" name="xp_per_10_minutes" min="1" max="20" value="' + esc(editing?.xp_per_10_minutes ?? 1) + '" required>') +
                        field('Daily practice XP cap', '<input type="number" name="daily_xp_cap" min="1" max="500" value="' + esc(editing?.daily_xp_cap ?? 12) + '" required>') +
                    '</div>' +
                    (editing ? '<div class="form-grid">' +
                        field('Status', '<select name="status">' + [['active', 'Active'], ['paused', 'Paused'], ['archived', 'Archived']].map(([k, l]) => '<option value="' + k + '" ' + (editing.status === k ? 'selected' : '') + '>' + l + '</option>').join('') + '</select>') +
                        field('Policy change note (if altered)', '<input name="policy_reason" maxlength="255" placeholder="Historical XP stays untouched">') +
                    '</div>' : '') +
                '</div></details>';
        } else if (kind === 'practice') {
            if (!skillsList.length) {
                toast('Create a skill first before logging practice.');
                openSkillsDialog('skill', {}, trigger);
                return;
            }
            const preSessionId = Number(opts.sessionId || 0);
            const sessions = skillsData?.unallocated_sessions || [];
            const selectedSession = sessions.find(s => +s.id === preSessionId);
            q('#skills-form-eyebrow').textContent = 'Time-based practice';
            q('#skills-form-title').textContent = preSessionId ? 'Allocate focus session' : 'Log deliberate practice';
            q('#skills-form-hint').textContent = 'Default 1 XP per 10 verified minutes, capped daily unless overridden.';

            html =
                skillSelect() +
                (sessions.length
                    ? field(
                        'Allocate from completed focus session (optional)',
                        '<select name="focus_session_id"><option value="">Manual deliberate practice log</option>' +
                            sessions.map(s => '<option value="' + s.id + '" ' + (+s.id === preSessionId ? 'selected' : '') + '>' + esc(s.task_title) + ' · ' + esc(s.remaining_minutes) + 'm unallocated</option>').join('') +
                        '</select>'
                    )
                    : '') +
                '<div class="form-grid">' +
                    field('Verified duration (minutes)', '<input type="number" name="minutes" min="1" max="' + (selectedSession ? selectedSession.remaining_minutes : 1440) + '" value="' + (selectedSession ? selectedSession.remaining_minutes : 30) + '" required>') +
                    field('Practiced at', '<input type="datetime-local" name="practiced_at" value="' + localNowInput() + '" required>') +
                '</div>' +
                field('What did you practice?', '<input name="title" maxlength="255" required value="' + esc(selectedSession ? 'Focused practice: ' + selectedSession.task_title : '') + '" placeholder="e.g. Ultrasonic weld calibration drills">') +
                field('Notes / reflection (optional)', '<textarea name="summary" rows="3" maxlength="4000" placeholder="Key takeaways, errors corrected, or reason if overriding daily cap…"></textarea>') +
                field('Evidence / reference URL (optional)', '<input type="url" name="artifact_url" placeholder="https://…">') +
                '<div class="form-grid">' + projectSelect() + taskSelect() + '</div>' +
                '<label class="check-label"><input type="checkbox" name="cap_override" value="1"> Explicit exception: allow exceeding today’s daily practice XP cap (requires note)</label>';
        } else if (kind === 'deliverable') {
            if (!skillsList.length) {
                toast('Create a skill first before logging a deliverable.');
                openSkillsDialog('skill', {}, trigger);
                return;
            }
            q('#skills-form-eyebrow').textContent = 'Applied-work evidence';
            q('#skills-form-title').textContent = 'Log deliverable';
            q('#skills-form-hint').textContent = 'Rubric-based 5–25 XP; requires concrete deliverable proof.';

            html =
                skillSelect() +
                '<div class="form-grid">' +
                    field('Evidence type', '<select name="evidence_type"><option value="deliverable">Concrete deliverable</option><option value="link">Published artifact / PR</option><option value="certificate">Certificate / credential</option></select>') +
                    field('Rubric quality', '<select name="rubric_grade"><option value="baseline">Baseline · 5 XP</option><option value="solid" selected>Solid · 12 XP</option><option value="strong">Strong · 18 XP</option><option value="exceptional">Exceptional · 25 XP</option></select>') +
                '</div>' +
                field('Deliverable title', '<input name="title" maxlength="255" required placeholder="e.g. Shipped double-entry ledger reconciliation">') +
                field('Artifact URL (optional if summary provided)', '<input type="url" name="artifact_url" placeholder="https://…">') +
                field('Outcome & verification summary', '<textarea name="summary" rows="3" maxlength="4000" placeholder="What was produced and how was it verified?"></textarea>') +
                '<div class="form-grid">' + projectSelect() + taskSelect() + '</div>' +
                field('Completed at', '<input type="datetime-local" name="practiced_at" value="' + localNowInput() + '" required>');
        } else if (kind === 'assessment') {
            if (!skillsList.length) {
                toast('Create a skill first before recording an assessment.');
                openSkillsDialog('skill', {}, trigger);
                return;
            }
            const currentSkill = skillsList.find(x => +x.id === preSkillId);
            const suggestedLevel = currentSkill && currentSkill.mastery_level !== 'unassessed' ? currentSkill.mastery_level : 'developing';
            q('#skills-form-eyebrow').textContent = 'Competence verification';
            q('#skills-form-title').textContent = 'Record mastery assessment';
            q('#skills-form-hint').textContent = 'Updates assessed mastery level + awards 10–50 rubric XP.';

            html =
                skillSelect() +
                '<div class="form-grid">' +
                    field('Assessed mastery level', '<select name="level_after" required>' + levelOptions(suggestedLevel, false) + '</select>') +
                    field('Assessment rigor / rubric', '<select name="rubric_grade"><option value="baseline">Baseline check · 10 XP</option><option value="solid" selected>Solid demonstration · 20 XP</option><option value="strong">Strong benchmark · 35 XP</option><option value="exceptional">Exceptional / external · 50 XP</option></select>') +
                '</div>' +
                '<div class="form-grid">' +
                    field('Confidence (1–5)', '<select name="confidence"><option value="">Keep current</option>' + [1, 2, 3, 4, 5].map(n => '<option value="' + n + '" ' + (+currentSkill?.confidence === n ? 'selected' : '') + '>' + n + ' / 5</option>').join('') + '</select>') +
                    field('Next review date', '<input type="date" name="next_review_at" value="' + esc(currentSkill?.next_review_at || '') + '">') +
                '</div>' +
                field('Assessment title', '<input name="title" maxlength="255" placeholder="e.g. Q4 practical benchmark review">') +
                field('Criteria met', '<textarea name="criteria_met" rows="2" maxlength="2000" placeholder="Which rubric thresholds were demonstrated?"></textarea>') +
                field('Remaining gaps / next edge', '<textarea name="gaps_identified" rows="2" maxlength="2000" placeholder="What separates current competence from the next level?"></textarea>') +
                field('Evaluation notes (required if no URL)', '<textarea name="notes" rows="3" maxlength="4000" placeholder="Objective evidence of current competence…"></textarea>') +
                field('Artifact / exam URL (optional)', '<input type="url" name="artifact_url" placeholder="https://…">');
        }

        q('#skills-form-fields').innerHTML = html;
        openDialog('#skills-dialog', 'input:not([type="hidden"]),select,textarea', trigger);
    }

    async function submitSkillsForm(e) {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        const payload = {};
        for (const [k, v] of fd.entries()) {
            if (k === 'goal_ids' || k === 'project_ids') continue;
            payload[k] = v;
        }
        if (currentKind === 'skill' || currentKind === 'edit-skill') {
            payload.goal_ids = fd.getAll('goal_ids').map(Number);
            payload.project_ids = fd.getAll('project_ids').map(Number);
        } else {
            payload.idempotency_key = currentIdempotencyKey;
            payload.cap_override = fd.get('cap_override') === '1';
        }

        const actionMap = {
            'skill': 'skill',
            'edit-skill': 'skill',
            'practice': 'skill-practice',
            'deliverable': 'skill-deliverable',
            'assessment': 'skill-assessment',
        };
        const saveBtn = q('#skills-form-save');
        const err = q('#skills-form-error');
        saveBtn.disabled = true;
        err.textContent = '';

        try {
            const res = await api(actionMap[currentKind], payload);
            closeDialog(q('#skills-dialog'));
            await load(); // keep global state.data.skills fresh for tasks
            await loadSkills();
            if (currentKind === 'practice') {
                toast(res.capped ? ('Logged ' + res.minutes + 'm (+' + res.xp_awarded + ' XP; daily cap reached)') : ('Logged ' + res.minutes + 'm (+' + res.xp_awarded + ' XP)'));
            } else if (currentKind === 'deliverable') {
                toast('Deliverable verified (+' + res.xp_awarded + ' XP)');
            } else if (currentKind === 'assessment') {
                toast('Mastery updated (+' + res.xp_awarded + ' XP)');
            } else {
                toast('Skill saved');
            }
        } catch (x) {
            err.textContent = x.message;
            err.scrollIntoView({ block: 'nearest' });
        } finally {
            saveBtn.disabled = false;
        }
    }

    document.addEventListener('click', async e => {
        const routeBtn = e.target.closest('[data-route="skills"]');
        if (routeBtn) {
            activeSkillId = 0;
            skillDetail = null;
            setTimeout(loadSkills, 0);
            return;
        }
        const openSkill = e.target.closest('[data-open-skill]');
        if (openSkill) {
            await openSkillDetail(openSkill.dataset.openSkill);
            return;
        }
        if (e.target.closest('[data-skills-back]')) {
            activeSkillId = 0;
            skillDetail = null;
            await loadSkills();
            return;
        }
        const dialogBtn = e.target.closest('[data-skills-dialog]');
        if (dialogBtn) {
            if (!skillsData) await loadSkills();
            openSkillsDialog(
                dialogBtn.dataset.skillsDialog,
                { skillId: dialogBtn.dataset.skillId, sessionId: dialogBtn.dataset.sessionId },
                dialogBtn
            );
            return;
        }
        const reverseBtn = e.target.closest('[data-skill-reverse]');
        if (reverseBtn) {
            const reason = prompt('Reason for reversing this XP entry (history will be preserved):', 'Owner correction');
            if (reason === null) return;
            try {
                await api('skill-event-reverse', { id: reverseBtn.dataset.skillReverse, reason });
                await load();
                await loadSkills();
                toast('XP entry reversed');
            } catch (err) {
                toast(err.message);
            }
            return;
        }
        const remindBtn = e.target.closest('[data-skill-remind]');
        if (remindBtn && skillDetail) {
            const when = prompt('When should Flox remind you to practice or review "' + skillDetail.skill.name + '"? (YYYY-MM-DD HH:MM)');
            if (!when) return;
            try {
                await api('reminder', {
                    operation: 'create',
                    title: 'Skill review: ' + skillDetail.skill.name,
                    remind_at: when,
                    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'Africa/Lagos',
                    linked_entity_type: 'skill',
                    linked_entity_id: +remindBtn.dataset.skillRemind,
                });
                toast('Skill reminder scheduled.');
            } catch (err) {
                toast(err.message);
            }
            return;
        }
        const createTaskBtn = e.target.closest('[data-create-skill-task]');
        if (createTaskBtn) {
            const sid = +createTaskBtn.dataset.createSkillTask;
            const check = q('#task-skill-picker input[type="checkbox"][value="' + sid + '"]');
            if (check) check.checked = true;
            openDialog('#task-dialog', '#task-title', createTaskBtn);
            return;
        }
        const openProjBtn = e.target.closest('[data-skill-open-project]');
        if (openProjBtn) {
            await openProject(+openProjBtn.dataset.skillOpenProject);
        }
    });

    q('#skills-period')?.addEventListener('change', loadSkills);
    q('#skills-status')?.addEventListener('change', loadSkills);
    if (location.hash === '#skills') setTimeout(loadSkills, 180);
})();
