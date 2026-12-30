const TRANSITIONS = Object.freeze({
    submitted: Object.freeze(["screening", "rejected", "withdrawn"]),
    screening: Object.freeze(["interview", "rejected", "withdrawn"]),
    interview: Object.freeze(["offered", "rejected", "withdrawn"]),
    offered: Object.freeze(["hired", "rejected", "withdrawn"]),
    hired: Object.freeze([]),
    rejected: Object.freeze([]),
    withdrawn: Object.freeze([]),
});

function isAuthorized(actor, application, nextStatus) {
    switch (actor.role) {
        case "candidate":
            return (
                actor.id != null &&
                application.candidate_id != null &&
                actor.id === application.candidate_id &&
                nextStatus === "withdrawn"
            );

        case "employer":
            return (
                actor.company_id != null &&
                application.company_id != null &&
                actor.company_id === application.company_id &&
                nextStatus !== "withdrawn"
            );

        case "admin":
            return true;

        default:
            return false;
    }
}

export function evaluateStatusTransition(actor, application, nextStatus) {
    if (
        !actor ||
        typeof actor !== "object" ||
        !application ||
        typeof application !== "object"
    ) {
        return { allowed: false, code: "FORBIDDEN" };
    }

    if (!isAuthorized(actor, application, nextStatus)) {
        return { allowed: false, code: "FORBIDDEN" };
    }

    if (
        typeof application.status !== "string" ||
        typeof nextStatus !== "string" ||
        !Object.hasOwn(TRANSITIONS, application.status)
    ) {
        return { allowed: false, code: "INVALID_TRANSITION" };
    }

    const allowedNext = TRANSITIONS[application.status];
    if (!allowedNext.includes(nextStatus)) {
        return { allowed: false, code: "INVALID_TRANSITION" };
    }

    return { allowed: true, code: "OK" };
}
