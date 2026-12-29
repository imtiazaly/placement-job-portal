export function filterOpportunities(opportunities, filters = {}) {
    if (!Array.isArray(opportunities)) {
        return [];
    }

    const safeFilters = filters && typeof filters === "object" ? filters : {};
    const normalizeText = (value) =>
        typeof value === "string" ? value.trim().toLowerCase() : "";

    const query = normalizeText(safeFilters.query);
    const workMode = normalizeText(safeFilters.work_mode);
    const skill = normalizeText(safeFilters.skill);

    const rawMinSalary = safeFilters.min_salary;
    const minSalary =
        typeof rawMinSalary === "number"
            ? rawMinSalary
            : typeof rawMinSalary === "string" && rawMinSalary.trim() !== ""
              ? Number(rawMinSalary)
              : NaN;
    const hasMinSalary = Number.isFinite(minSalary);

    return opportunities
        .filter((item) => {
            if (!item || typeof item !== "object") {
                return false;
            }

            if (item.status !== "active") {
                return false;
            }

            if (query) {
                const title = normalizeText(item.title);
                const company = normalizeText(item.company);
                if (!title.includes(query) && !company.includes(query)) {
                    return false;
                }
            }

            if (
                workMode &&
                workMode !== "all" &&
                normalizeText(item.work_mode) !== workMode
            ) {
                return false;
            }

            if (hasMinSalary) {
                const salaryMax =
                    typeof item.salary_max === "number" &&
                    Number.isFinite(item.salary_max)
                        ? item.salary_max
                        : NaN;
                if (!Number.isFinite(salaryMax) || salaryMax < minSalary) {
                    return false;
                }
            }

            if (skill) {
                if (!Array.isArray(item.skills)) {
                    return false;
                }
                const hasSkill = item.skills.some(
                    (entry) => normalizeText(entry) === skill,
                );
                if (!hasSkill) {
                    return false;
                }
            }

            return true;
        })
        .sort((a, b) => {
            const salaryA =
                typeof a.salary_max === "number" &&
                Number.isFinite(a.salary_max)
                    ? a.salary_max
                    : -Infinity;
            const salaryB =
                typeof b.salary_max === "number" &&
                Number.isFinite(b.salary_max)
                    ? b.salary_max
                    : -Infinity;

            if (salaryB !== salaryA) {
                return salaryB - salaryA;
            }

            if (typeof a.id === "number" && typeof b.id === "number") {
                return a.id - b.id;
            }

            return String(a.id ?? "").localeCompare(String(b.id ?? ""));
        })
        .map((item) => item.id);
}
