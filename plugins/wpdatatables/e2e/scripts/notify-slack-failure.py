#!/usr/bin/env python3
"""Slack Incoming Webhook for a failed E2E job. Never prints the webhook URL."""

import json
import os
import sys
import urllib.error
import urllib.request

MAX_FAILURES = 12
MAX_ERROR_CHARS = 500
REPORT = os.environ.get("PLAYWRIGHT_JSON", "e2e/test-results/results.json")


def env(*names):
    for name in names:
        value = os.environ.get(name, "").strip()
        if value:
            return value
    return ""


def actions_url():
    explicit = env("RUN_URL")
    if explicit:
        return explicit
    server = env("GITHUB_SERVER_URL")
    repo = env("GITHUB_REPOSITORY")
    run_id = env("GITHUB_RUN_ID")
    if server and repo and run_id:
        return f"{server}/{repo}/actions/runs/{run_id}"
    return ""


def clip(text, limit=MAX_ERROR_CHARS):
    cleaned = "\n".join(line.rstrip() for line in str(text or "").splitlines()).strip()
    if len(cleaned) <= limit:
        return cleaned
    return cleaned[: limit - 1] + "…"


def error_detail(test):
    last = (test.get("results") or [{}])[-1]
    err = last.get("error") or (last.get("errors") or [None])[0]
    if isinstance(err, dict):
        return clip(err.get("message") or err.get("stack"))
    return clip(err)


def failed_tests(report):
    found = []

    def walk(suite, file_name=""):
        file_name = suite.get("file") or file_name
        for child in suite.get("suites") or []:
            walk(child, file_name)
        for spec in suite.get("specs") or []:
            file_name = spec.get("file") or file_name
            tests = [t for t in spec.get("tests") or [] if t.get("status") == "unexpected"]
            if not tests:
                continue
            name = spec.get("title") or "unnamed test"
            file_label = os.path.basename(file_name)
            label = f"{file_label} › {name}" if file_label else name
            retries = max(len(tests[-1].get("results") or []) - 1, 0)
            found.append((label, error_detail(tests[-1]), retries))

    for suite in report.get("suites") or []:
        walk(suite)
    return found


def load_report():
    try:
        with open(REPORT, encoding="utf-8") as handle:
            return json.load(handle)
    except (OSError, json.JSONDecodeError) as error:
        print(f"No Playwright JSON report: {error}", file=sys.stderr)
        return None


def message_text(report):
    lines = ["*wpDataTables E2E failed*"]

    url = actions_url()
    if url:
        lines.append(f"<{url}|Open GitHub Actions run>")
    report_url = env("REPORT_URL")
    if report_url:
        lines.append(f"<{report_url}|Download Playwright HTML report (zip)>")

    meta = []
    workflow = env("GITHUB_WORKFLOW")
    plugin_ref = env("PLUGIN_REF")
    ref = env("GIT_REF", "GITHUB_REF_NAME")
    # GITHUB_SHA identifies the triggering commit, which may differ from the checked-out branch.
    sha = env("PLUGIN_SHA")[:7]
    event = env("GITHUB_EVENT_NAME")
    php = env("PHP_VERSION")
    wp = env("WP_VERSION")
    if workflow:
        meta.append(workflow)
    if plugin_ref:
        meta.append(f"`{plugin_ref}`")
    elif ref:
        meta.append(f"`{ref}`")
    if sha:
        meta.append(f"`{sha}`")
    if event:
        meta.append(event)
    if php:
        meta.append(f"PHP {php}")
    if wp:
        meta.append(f"WP {wp}")
    if meta:
        lines.append(" · ".join(meta))

    if report is None:
        lines.append("Job failed before Playwright wrote a report (build, WordPress setup, or suite startup).")
        if url:
            lines.append("Logs are on the Actions run.")
        return "\n".join(lines)

    stats = report.get("stats") or {}
    lines.append(
        f"{stats.get('unexpected', 0)} failed · "
        f"{stats.get('expected', 0)} passed · "
        f"{stats.get('flaky', 0)} flaky · "
        f"{stats.get('skipped', 0)} skipped"
    )
    if not report_url:
        lines.append("Playwright HTML report and diagnostics are artifacts on the Actions run.")

    failures = failed_tests(report)
    if not failures:
        return "\n".join(lines)

    lines.append("")
    lines.append("*Failed tests*")
    for name, err, retries in failures[:MAX_FAILURES]:
        suffix = f" (after {retries} retr{'y' if retries == 1 else 'ies'})" if retries else ""
        lines.append(f"• `{name}`{suffix}")
        if err:
            for err_line in err.splitlines():
                lines.append(f"    {err_line}")
    extra = len(failures) - MAX_FAILURES
    if extra > 0:
        lines.append(f"_…and {extra} more on the Actions run_")

    return "\n".join(lines)


def post(text):
    webhook = env("SLACK_WEBHOOK_URL")
    if not webhook:
        print("SLACK_WEBHOOK_URL is not set; skipping.", file=sys.stderr)
        return

    request = urllib.request.Request(
        webhook,
        data=json.dumps({"text": text}).encode(),
        headers={"Content-Type": "application/json"},
    )
    try:
        with urllib.request.urlopen(request, timeout=20) as response:
            response.read()
    except urllib.error.HTTPError as error:
        print(f"Slack webhook returned HTTP {error.code}", file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    post(message_text(load_report()))
