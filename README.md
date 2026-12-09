# Qase PHP Commons

This module is an SDK for developing test reporters for Qase TMS.
You should use it if you're developing your own test reporter for a special-purpose framework.

To report results from tests using a popular framework or test runner,
don't install this module directly and
use the corresponding reporter module instead:

* [PHPUnit](https://github.com/qase-tms/qase-phpunit)
* [Pest](https://github.com/qase-tms/qase-pest)
* [Codeception](https://github.com/qase-tms/qase-codeception)

## Installation

```bash
composer require qase/php-commons
```

## Configuration

Qase PHP Reporters can be configured in multiple ways:

* using a config file `qase.config.json`
* using environment variables

All configuration options are listed in the table below:

| Description                                                                                                                | Config file                | Environment variable            | Default value                           | Required | Possible values            |
|----------------------------------------------------------------------------------------------------------------------------|----------------------------|---------------------------------|-----------------------------------------|----------|----------------------------|
| **Common**                                                                                                                 |                            |                                 |                                         |          |                            |
| Mode of reporter                                                                                                           | `mode`                     | `QASE_MODE`                     | `off`                                   | No       | `testops`, `report`, `off` |
| Fallback mode of reporter                                                                                                  | `fallback`                 | `QASE_FALLBACK`                 | `off`                                   | No       | `testops`, `report`, `off` |
| Environment slug                                                                                                           | `environment`              | `QASE_ENVIRONMENT`              | undefined                               | No       | Any string                 |
| Root suite                                                                                                                 | `rootSuite`                | `QASE_ROOT_SUITE`               | undefined                               | No       | Any string                 |
| Enable debug logs                                                                                                          | `debug`                    | `QASE_DEBUG`                    | `False`                                 | No       | `True`, `False`            |
| Enable console logging                                                                                                     | `logging.console`          | `QASE_LOGGING_CONSOLE`          | `True`                                  | No       | `True`, `False`            |
| Enable file logging. `logs/log_<date>.log` in the working directory, created on the first entry                              | `logging.file`             | `QASE_LOGGING_FILE`             | `True`                                  | No       | `True`, `False`            |
| **Framework integration** (see [Framework options](#framework-options))                                                    |                            |                                 |                                         |          |                            |
| Send the test framework's groups as Qase tags                                                                              | `framework.tagsFromGroups` | `QASE_FRAMEWORK_TAGS_FROM_GROUPS` | `False`                               | No       | `True`, `False`            |
| Report an incomplete test as `skipped` instead of `failed`                                                                 | `framework.incompleteAsSkipped` | `QASE_FRAMEWORK_INCOMPLETE_AS_SKIPPED` | `False`                     | No       | `True`, `False`            |
| Attach the screenshot and page source the framework saved for a failed test (Codeception)                                  | `framework.attachFailureArtifacts` | `QASE_FRAMEWORK_ATTACH_FAILURE_ARTIFACTS` | `False`               | No       | `True`, `False`            |
| **Qase Report configuration**                                                                                              |                            |                                 |                                         |          |                            |
| Driver used for report mode                                                                                                | `report.driver`            | `QASE_REPORT_DRIVER`            | `local`                                 | No       | `local`                    |
| Path to save the report                                                                                                    | `report.connection.path`   | `QASE_REPORT_CONNECTION_PATH`   | `./build/qase-report`                   |          |                            |
| Local report format                                                                                                        | `report.connection.format` | `QASE_REPORT_CONNECTION_FORMAT` | `json`                                  |          | `json`                     |
| **Qase TestOps configuration**                                                                                             |                            |                                 |                                         |          |                            |
| Token for [API access](https://developers.qase.io/#authentication)                                                         | `testops.api.token`        | `QASE_TESTOPS_API_TOKEN`        | undefined                               | Yes      | Any string                 |
| Qase API host. `qase.io` is the US cluster; set `eu.qase.io` if your workspace is on the EU cluster (you open Qase at `app-eu.qase.io`). For enterprise users, specify address: `example.qase.io` | `testops.api.host`         | `QASE_TESTOPS_API_HOST`         | `qase.io`                               | Yes, on the EU cluster | Any string                 |
| API request timeout in seconds                                                                                             | `testops.api.timeout`      | `QASE_TESTOPS_API_TIMEOUT`      | `30`                                    | No       | Any positive integer       |
| Number of extra attempts for a failed API request                                                                          | `testops.api.retries`      | `QASE_TESTOPS_API_RETRIES`      | `3`                                     | No       | Any non-negative integer   |
| Base delay between retries in seconds, doubled on every attempt                                                            | `testops.api.retryBackoff` | `QASE_TESTOPS_API_RETRY_BACKOFF`| `1.0`                                   | No       | Any positive number        |
| Code of your project, which you can take from the URL: `https://app.qase.io/project/DEMOTR` - `DEMOTR` is the project code | `testops.project`          | `QASE_TESTOPS_PROJECT`          | undefined                               | Yes      | Any string                 |
| ID of an existing test run to report into. The reporter does not complete a run it did not create                       | `testops.run.id`           | `QASE_TESTOPS_RUN_ID`           | undefined                               | No       | Any integer                |
| Qase test run title                                                                                                        | `testops.run.title`        | `QASE_TESTOPS_RUN_TITLE`        | `Automated Run <Current date and time>` | No       | Any string                 |
| Qase test run description                                                                                                  | `testops.run.description`  | `QASE_TESTOPS_RUN_DESCRIPTION`  | undefined                               | No       | Any string                 |
| Qase test run complete                                                                                                     | `testops.run.complete`     | `QASE_TESTOPS_RUN_COMPLETE`     | `True`                                  |          | `True`, `False`            |
| Qase test run tags | `testops.run.tags`         | `QASE_TESTOPS_RUN_TAGS`         | undefined                               | No       | Config: array of strings, Env: comma-separated string |
| External issue type | `testops.run.externalLink.type` | `QASE_TESTOPS_RUN_EXTERNAL_LINK_TYPE` | undefined                               | No | `jiraCloud`, `jiraServer` |
| External issue URL | `testops.run.externalLink.link` | `QASE_TESTOPS_RUN_EXTERNAL_LINK_URL` | undefined                               | No | Any valid URL string |
| Qase test plan ID                                                                                                          | `testops.plan.id`          | `QASE_TESTOPS_PLAN_ID`          | undefined                               | No       | Any integer                |
| Size of batch for sending test results                                                                                     | `testops.batch.size`       | `QASE_TESTOPS_BATCH_SIZE`       | `200`                                   | No       | Any positive integer; keep it at `200` or below |
| Enable defects for failed test cases                                                                                       | `testops.defect`           | `QASE_TESTOPS_DEFECT`           | `False`                                 | No       | `True`, `False`            |
| Enable public report link generation after run completion                                                                 | `testops.showPublicReportLink` | `QASE_TESTOPS_SHOW_PUBLIC_REPORT_LINK` | `False`                                 | No       | `True`, `False`            |
| Configuration values to associate with test run                                                                            | `testops.configurations.values` | `QASE_TESTOPS_CONFIGURATIONS_VALUES` | `[]`                                    | No       | Comma-separated key=value pairs |
| Create configuration groups and values if they don't exist                                                                | `testops.configurations.createIfNotExists` | `QASE_TESTOPS_CONFIGURATIONS_CREATE_IF_NOT_EXISTS` | `False`                                 | No       | `True`, `False`            |
| Status filter for test results                                                                                             | `testops.statusFilter`     | `QASE_TESTOPS_STATUS_FILTER`     | `[]`                                    | No       | Comma-separated string       |
| Status mapping for test results                                                                                            | `statusMapping`           | `QASE_STATUS_MAPPING`            | `{}`                                    | No       | JSON object or comma-separated key=value pairs |

### Example `qase.config.json` config

```json
{
  "mode": "testops",
  "fallback": "report",
  "debug": false,
  "environment": "local",
  "statusMapping": {
    "invalid": "failed",
    "skipped": "passed"
  },
  "framework": {
    "tagsFromGroups": true,
    "incompleteAsSkipped": true,
    "attachFailureArtifacts": true
  },
  "report": {
    "driver": "local",
    "connection": {
      "path": "./build/qase-report",
      "format": "json"
    }
  },
  "testops": {
    "api": {
      "token": "<token>",
      "host": "qase.io",
      "timeout": 30,
      "retries": 3,
      "retryBackoff": 1.0
    },
    "run": {
      "title": "Regress run",
      "description": "Regress run description",
      "complete": true,
      "tags": ["tag1", "tag2"],
      "externalLink": {
        "type": "jiraCloud",
        "link": "PROJ-123"
      }
    },
    "defect": false,
    "showPublicReportLink": true,
    "project": "<project_code>",
    "batch": {
      "size": 100
    },
    "configurations": {
      "values": [
        {
          "name": "browser",
          "value": "chrome"
        },
        {
          "name": "version",
          "value": "latest"
        },
        {
          "name": "environment",
          "value": "staging"
        }
      ],
      "createIfNotExists": true
    },
    "statusFilter": ["skipped", "blocked", "untested"]
  }
}
```

### Environment Variables Example

You can also configure configurations using environment variables:

```bash
export QASE_TESTOPS_CONFIGURATIONS_VALUES="browser=chrome,version=latest,environment=staging"
export QASE_TESTOPS_CONFIGURATIONS_CREATE_IF_NOT_EXISTS=true
export QASE_TESTOPS_STATUS_FILTER="skipped,blocked,untested"
export QASE_TESTOPS_RUN_EXTERNAL_LINK_TYPE="jiraCloud"
export QASE_TESTOPS_RUN_EXTERNAL_LINK_URL="PROJ-123"
export QASE_TESTOPS_SHOW_PUBLIC_REPORT_LINK=true
export QASE_STATUS_MAPPING="invalid=failed,skipped=passed"
export QASE_TESTOPS_API_TIMEOUT=30
export QASE_TESTOPS_API_RETRIES=3
export QASE_TESTOPS_API_RETRY_BACKOFF=1.0
```

The `QASE_TESTOPS_CONFIGURATIONS_VALUES` should be a comma-separated list of key=value pairs.

### Result Delivery

Results are sent to Qase in batches of `testops.batch.size`. A batch stays in the
reporter buffer until the API confirms it, so a failed request never destroys the
results it was carrying:

* Transient failures (connection errors, `408`, `429`, `5xx`) are retried
  `testops.api.retries` times with an exponential backoff. When a `429` response
  carries a `Retry-After` header, that value is used instead of the computed delay.
* Permanent failures (`400`, `401`, `403`, `404`, `413`, `422`, `507`) are not
  retried — they fail the same way on a second attempt.
* Retrying is safe because every result carries an idempotency key, so a batch
  that was accepted but whose response was lost is not duplicated.
* The same retries cover completing the test run, uploading attachments and looking up
  the run and environment. Creating the test run is not retried: a run created
  by a request whose response was lost would be created twice.
* If a batch is still undeliverable after the retries, the reporter logs how many
  results could not be sent, hands them to the fallback reporter, and **does not
  complete the test run** — an incomplete run is a visible signal that the data
  in Qase is partial.

### How Configurations Work

Configurations in Qase TestOps work as follows:

* **name** field represents the configuration group (e.g., "browser", "environment")
* **value** field represents the configuration item within that group (e.g., "chrome", "staging")
* When `createIfNotExists` is true, the system will:
  1. Create a configuration group with the specified name if it doesn't exist
  2. Create a configuration item with the specified value in that group
  3. Associate the configuration item ID with the test run

### Status Filtering

You can filter out test results with specific statuses using the `statusFilter` configuration option:

**Config file example:**

```json
{
  "testops": {
    "statusFilter": ["skipped", "blocked", "untested"]
  }
}
```

**Environment variable example:**

```bash
export QASE_TESTOPS_STATUS_FILTER="skipped,blocked,untested"
```

**Available statuses:**

* `passed` - Test passed successfully
* `failed` - Test failed
* `skipped` - Test was skipped
* `blocked` - Test was blocked
* `invalid` - Test failed due to non-assertion error
* `untested` - Test was not tested

When `statusFilter` is configured, results with the specified statuses will be excluded from being sent to Qase TestOps.

### Status Mapping

You can map (transform) test result statuses using the `statusMapping` configuration option. This is useful when you need to convert statuses from your testing framework to match Qase's expected statuses.

**Config file example:**

```json
{
  "statusMapping": {
    "invalid": "failed",
    "skipped": "passed"
  }
}
```

**Environment variable example:**

```bash
export QASE_STATUS_MAPPING="invalid=failed,skipped=passed"
```

**Available statuses for mapping:**

* `passed` - Test passed successfully
* `failed` - Test failed due to assertion error
* `skipped` - Test was skipped
* `blocked` - Test was blocked
* `invalid` - Test failed due to non-assertion error (network issues, syntax errors)

**How status mapping works:**

* Status mapping is applied **before** status filtering
* Mapping is applied to test results and to their steps at every nesting level. Steps have no
  `invalid` status, so a step mapped to `invalid` gets `failed`
* Invalid mappings are ignored and logged as errors
* Mapping is applied centrally for all reporters regardless of testing framework
* Changes are logged for debugging purposes

**Example scenarios:**

1. **Convert invalid to failed**: Map `invalid` status to `failed` to treat infrastructure issues as test failures
2. **Convert skipped to passed**: Map `skipped` status to `passed` to include skipped tests in pass rate calculations
3. **Multiple mappings**: Apply different mappings for different statuses in a single configuration

**Validation rules:**

* Source and target statuses must be valid (from the list above)
* Source and target cannot be the same (redundant mappings are ignored)
* Case-sensitive validation (e.g., `PASSED` is invalid, use `passed`)
* Non-string values are ignored

### Framework options

These options change how the test framework's own data is reported. All are off by default, so results do not
change until you turn one on.

* `framework.tagsFromGroups`: the test's groups become Qase tags, merged with the tags set by the reporter's own
  attribute or method without duplicates. Groups come from `#[Group]` in PHPUnit (and `@group` before PHPUnit 12),
  `->group()` and `uses()->group()` in Pest, and `@group` or `#[Group]` in Codeception.
* `framework.incompleteAsSkipped`: a test marked incomplete (`markTestIncomplete()`, a Pest test declared without a
  body, Codeception `$scenario->incomplete()`) is reported as `skipped`. Without it, an incomplete test is reported as
  `failed`. Status mapping is applied after this option. A Pest `->todo()` test is reported as `skipped` either way.
* `framework.attachFailureArtifacts`: a failed Codeception test gets the files its modules saved for the failure,
  such as the WebDriver screenshot (`.png`) and page source (`.html`) in `tests/_output`.

```bash
export QASE_FRAMEWORK_TAGS_FROM_GROUPS=true
export QASE_FRAMEWORK_INCOMPLETE_AS_SKIPPED=true
export QASE_FRAMEWORK_ATTACH_FAILURE_ARTIFACTS=true
```

### External Issue Integration

You can link test runs to external issues (like Jira tickets) by configuring the `externalLink` option:

**Config file example:**

```json
{
  "testops": {
    "run": {
      "externalLink": {
        "type": "jiraCloud",
        "link": "PROJ-123"
      }
    }
  }
}
```

**Environment variables example:**

```bash
export QASE_TESTOPS_RUN_EXTERNAL_LINK_TYPE="jiraCloud"
export QASE_TESTOPS_RUN_EXTERNAL_LINK_URL="PROJ-123"
```

**Supported external issue types:**

* `jiraCloud` - For Jira Cloud instances
* `jiraServer` - For Jira Server/Data Center instances

When an external link is configured, the system will automatically associate the test run with the specified external issue after the run is created.

**Technical Details:**

* External issue functionality uses the Qase API v1 client
* The system automatically maps internal enum values to API enum values:
  * `jiraCloud` → `jira-cloud`
  * `jiraServer` → `jira-server`
* API calls are made using the official Qase API client models (`RunexternalIssues` and `RunexternalIssuesLinksInner`)
