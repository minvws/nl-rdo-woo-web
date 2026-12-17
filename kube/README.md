# Woo Platform on Kubernetes

Runs Woo on a local [k3d](https://k3d.io) cluster with Helm: the `woo` chart once per tenant, and the backing services of `compose.yml` with the
`woo-local-deps` chart. The images are built from this checkout and pushed to a registry that belongs to the cluster.

## Quick start

```shell
task kube:install   # once: installs k3d
task kube:deploy    # cluster, images, backing services and every tenant in LOCAL_TENANTS
```

Then log in on <http://admin-minvws.localhost:8280/balie/login> as `minvws@woo.local` with the password `password`, and the 2fa code from an
authenticator app with the secret `WOOLOCALTOTPSECRETFORTESTING2345`, or from:

```shell
task kube:user:otp   # TENANT=minfin for minfin
```

The public site is on <http://public-minvws.localhost:8280/>. The same goes for `minfin`. Run `task kube:deploy` again after a code change.

## Dependencies

- [k3d](https://k3d.io/stable/#releases)
  - Quick install: `task kube:install`
- Docker, logged in to `ghcr.io` (see [Registry credentials](#registry-credentials))

## Managing the cluster

The local cluster is a single-node [k3d](https://k3d.io) cluster named `woo-cluster`, configured by [k3d-woo.yml](k3d-woo.yml).

| Action  | Command           | What it does                                                                                                       |
|---------|-------------------|--------------------------------------------------------------------------------------------------------------------|
| Start   | `task kube:up`    | Creates and starts the cluster when it doesn't exist, and writes `kube/kubeconfig` and `kube/kubeconfig.internal`. |
| Restart | `task kube:reset` | Deletes the cluster and creates a fresh one (`down` followed by `up`).                                             |
| Stop    | `task kube:stop`  | Stops the cluster's containers. The cluster and its state are kept.                                                |
| Down    | `task kube:down`  | Deletes the cluster, its state, its registry and the generated kubeconfig files.                                   |
| Status  | `task kube:ps`    | Lists the k3d clusters and nodes.                                                                                  |

`task kube:up` only creates a cluster when none exists, so it won't start a stopped cluster. To resume a cluster stopped with `task kube:stop`, run:

```shell
k3d cluster start woo-cluster
```

`task kube:reset` throws away everything inside the cluster. Use it to start clean, or to pick up changes to `k3d-woo.yml` or to your registry credentials.

### Using kubectl and helm

`task kube:shell` opens a shell with `kubectl`, `helm`, `kubectx`, `kubens` and `kubeconform`, so they don't have to be installed on your machine.
It runs the `kube` service from `compose.yml`: the `utils` image on the cluster's Docker network (`k3d-woo-cluster`), with `KUBECONFIG` set to `kube/kubeconfig.internal`.
`task kube:up` writes that file, with the API server at `https://k3d-woo-cluster-serverlb:6443`, the load balancer's name on that network. `kubens` saves the namespace you pick in it.

The service only starts while the cluster exists. Without it, compose stops with `network k3d-woo-cluster declared as external, but could not be found`.

To use your own `kubectl` instead, point it at `kube/kubeconfig` (git-ignored), which `task kube:up` writes instead of changing `~/.kube/config`:

```shell
export KUBECONFIG="$PWD/kube/kubeconfig"
kubectl get nodes
```

### Ports and routing

| Port   | Bound to    | What                                                                                       |
|--------|-------------|--------------------------------------------------------------------------------------------|
| `8280` | all         | HTTP into the cluster, through Traefik's `traefik-gateway`. Hosts like `*.localhost:8280`. |
| `5050` | `127.0.0.1` | The local image registry, see below.                                                       |
| random | all         | The Kubernetes API, as in `kube/kubeconfig`.                                               |

Applications are exposed with Gateway API `HTTPRoute`s on the Gateway `traefik-gateway` in `kube-system`. k3s installs the Gateway API CRDs with its bundled Traefik.
[k3d/traefik-config.yaml](k3d/traefik-config.yaml) switches Traefik's Gateway provider on, and lets routes from every namespace attach to the `web` listener.
`*.localhost` resolves to `127.0.0.1`, so a route for `public-minvws.localhost` is reachable on `http://public-minvws.localhost:8280` without changing `/etc/hosts`.
The Host header includes the port (`public-minvws.localhost:8280`).

### Local image registry

The cluster comes with a registry at `woo-registry.localhost:5050`, for the images built from this repository. The nodes pull from it over HTTP.
Push to it with `registry.insecure=true`, because it has no TLS:

```shell
docker buildx build --output type=image,name=woo-registry.localhost:5050/<image>:<tag>,push=true,registry.insecure=true .
```

The registry belongs to the cluster: `task kube:down` and `task kube:reset` delete it, with its images.

`task kube:build` builds the Woo images the cluster runs and pushes them there: the `production` bake group (the release, `docs` and `api-docs` images)
for the local tenants. `TENANT=minvws` builds one tenant. The `clamav` image is built by `task kube:deps:up`, see [Backing services](#backing-services).

- The tag is `git describe --tags --always --dirty=-dev`, e.g. `v3.9.0-285-g9dd7d3fcd`. Uncommitted changes add `-dev`, so rebuilding them keeps the same tag.
  Untracked files are built in, but don't add `-dev`.
- The tag of the last build is saved in `kube/.image-tag` (git-ignored), so a deploy can use what was pushed rather than the code as it is now.
- `/version.json` of the PHP images shows the tag, so you can see which build a pod runs.

`task kube:registry` lists what the registry holds: one row per image, tag and platform, with the short manifest digest and the compressed size.
A `*` marks the tag of the last `task kube:build`. Two tags only share a digest when they're the same image: the version and commit are in its labels,
so builds of different commits always differ, even when their layers are the same.

The registry API works from your host too, e.g. `curl http://woo-registry.localhost:5050/v2/_catalog`. In a container, curl resolves `*.localhost`
to the container itself, which is why the task passes it the registry container's address.

The images the node has pulled, from any registry, are in containerd:

```shell
docker exec k3d-woo-cluster-server-0 crictl images
```

`task kube:registry:prune` deletes every tag that isn't the last `task kube:build` and that no pod or workload in the cluster refers to (the old
ReplicaSets a Deployment keeps at 0 replicas for a rollback don't count), after asking
(`-- --yes` skips that). It removes the tags in the registry's storage and runs the registry's garbage collection, because the registry doesn't accept
deletes, then restarts it. It also removes the node's copies of this registry's images that no container uses; the images of k3s stay.
The garbage collection of `registry:2.8.3` would break multi-platform images, so the task stops if it would keep one; `kube:build` doesn't push them.

## Backing services

`task kube:deps:up` installs the backing services of Woo with the [woo-local-deps](charts/woo-local-deps) chart, as release `woo-deps` in namespace
`woo-deps`. They're the services of `compose.yml`, with the same images and passwords, synced by hand. The chart is only for the local cluster and is
never published.

| Service         | Address in the cluster        | Notes                                                                                     |
|-----------------|-------------------------------|-------------------------------------------------------------------------------------------|
| Postgres        | `postgres.woo-deps:5432`      | `postgres`/`postgres`, with a volume. The Woo releases create their own databases.        |
| KeyDB           | `redis.woo-deps:6379`         |                                                                                           |
| RabbitMQ        | `rabbitmq.woo-deps:5672`      | A vhost and user (`<tenant>`/`secret`) per tenant. Management on port 15672.              |
| Elasticsearch   | `elasticsearch.woo-deps:9200` | `elastic`/`secret`, with a volume. The roles and users of `docker/elasticsearch/init`.    |
| Tika            | `tika.woo-deps:9998`          |                                                                                           |
| ClamAV          | `clamav.woo-deps:3310`        | The `clamav` image, built and pushed to the cluster's registry by `task kube:deps:up`.    |
| RustFS (S3)     | `rustfs.woo-deps:9000`        | `root`/`password`, with a volume. The buckets `<tenant>-<bucket>` of `Taskfile.s3.yml`.   |

- The tenants are `LOCAL_TENANTS`, like `task up`: they get the RabbitMQ vhosts and the buckets. Elasticsearch only has users for `minvws` and `minfin`.
- After every install and upgrade, two Jobs run again: `elasticsearch-init` runs `docker/elasticsearch/init/init.sh`, and `rustfs-buckets` creates
  the buckets. Both only add what's missing, so `task kube:deps:up` can run as often as you like.
- `task kube:deps:up` first runs `task kube:build:clamav`. Its tag is the git tree hash of `docker/clamav`, plus `-dev` for uncommitted changes, so it
  only changes when ClamAV does. The build is skipped when the registry already has that tag; a `-dev` tag is always rebuilt and ClamAV restarted.
- The chart reads `docker/elasticsearch` through the symlink `charts/woo-local-deps/files/elasticsearch`, so the init files aren't copied.
- `task kube:deps:down` uninstalls the release and deletes the namespace, with the volumes and so all data.

## Woo

`task kube:deploy` does everything after a code change: it starts the cluster when needed, builds and pushes the images, installs the backing
services and deploys every local tenant. Every step only changes what's needed, so it's safe to run again. `TENANT=minvws` limits the build and
the deploy to one tenant.

`task kube:woo:up` only deploys: it installs or upgrades the [woo](charts/woo) chart for every tenant in `LOCAL_TENANTS`, as release `woo-<tenant>`
in namespace `woo-<tenant>`, with the images of the last `task kube:build`. `TENANT=minvws` limits it to one tenant, `TAG=<tag>` uses other images
from the registry. The values for the local cluster are in [values/k3d.yaml](values/k3d.yaml): the registry, the host names and the addresses of the
backing services. It stops when a tenant has no images with that tag in the registry, e.g. after `task kube:build TENANT=minvws`.

| Tenant   | Public site                            | Admin (balie)                                    |
|----------|----------------------------------------|--------------------------------------------------|
| `minvws` | <http://public-minvws.localhost:8280/> | <http://admin-minvws.localhost:8280/balie/login> |
| `minfin` | <http://public-minfin.localhost:8280/> | <http://admin-minfin.localhost:8280/balie/login> |

`*.localhost` resolves to your own machine, so there's nothing to add to `/etc/hosts`. Each tenant also runs a worker, which consumes the
RabbitMQ queues of its vhost.

The public host also serves the documentation, as the images serve it: `/documentatie/` from the `docs` image and `/api/` (the API documentation)
from the `api-docs` image, e.g. <http://public-minvws.localhost:8280/documentatie/>. Everything else goes to the public site.

Every `task kube:woo:up` ends with `task kube:woo:users`, which makes sure each tenant has a tenant admin `<tenant>@woo.local` with the password
`password`, e.g. `minvws@woo.local`. It uses `woopie:user:ensure`, so it creates the user once and resets the password on every run, without asking
for a new one at the first login. The 2fa secret is fixed as well, `WOOLOCALTOTPSECRETFORTESTING2345` (the same as the Robot Framework admin's), so
you add it to an authenticator app once and that entry works for every tenant; `task kube:woo:users TOTP_SECRET=<base32>` (at least 16 characters)
sets another one. `task kube:user:otp` prints the current 2fa code of `minvws@woo.local`, `TENANT=minfin` that of `minfin@woo.local`.
Only this Taskfile creates these users: the chart knows nothing about these users, so a remote environment never gets them.

`task kube:console TENANT=<tenant> -- <command>` runs `bin/console` in the tenant's admin pod. More users for the admin:

```shell
task kube:console TENANT=minvws -- woopie:user:create "email@example.org" "full name" --tenant-admin
```

It prints the password, the 2fa token (also as a QR code) and recovery codes. Instead of an authenticator app, you can get the current 2fa code
with `task kube:console TENANT=minvws -- woopie:user:totp-code email@example.org`. The session cookie is `secure`; Chromium-based browsers accept
it on `http://*.localhost`, curl doesn't.

- Before the new pods start, a Job runs the database migrations, and creates the database `woo_<tenant>` in the Postgres of `woo-deps` when it's
  missing.
- After the pods are ready, two Jobs run in the worker image: `woopie:index:create <tenant>-initial --read --write --if-not-exists` creates the
  tenant's Elasticsearch index the first time, and `woopie:post-deploy` creates missing content pages and runs the initial tenant setup.
- Images with a `-dev` tag are restarted after every `up`, because a rebuild of uncommitted changes keeps the same tag.
- The containers run with a read-only root filesystem. They can only write to `/tmp`, the cache pools (an init container copies the warmed pools of
  the image there first), `var/log`, `var/working_copy`, `~/cache` and Apache's run and lock directories, all emptyDirs.
  `securityContext.readOnlyRootFilesystem: false` switches it off.
- `task kube:woo:secret` (run by `up`) creates the Secret `woo-<tenant>-secrets` with `APP_SECRET` and `DATABASE_ENCRYPTION_KEY` once. The
  original is kept in `woo-deps`, next to the database it encrypts, and copied into the tenant's namespace. The key is made by
  `bin/console generate:database-key` in a short-lived pod, because the images are only in the cluster's registry.
- `task kube:woo:down` uninstalls the release and deletes the tenant's namespace. The database, the Elasticsearch index, the buckets and the Secret
  stay in `woo-deps`, so a following `up` continues with the same data. `task kube:deps:down` removes those too.

## Charts

| Chart                                         | What                                                                                                    |
|-----------------------------------------------|---------------------------------------------------------------------------------------------------------|
| [woo](charts/woo)                             | One tenant: admin, public, worker, docs and api-docs (publication API disabled), plus the hook Jobs.    |
| [woo-local-deps](charts/woo-local-deps)       | The backing services for the local cluster only. Never published.                                       |

`task kube:lint` runs `helm lint --strict` on both, and validates what they render with `kubeconform` against the cluster's Kubernetes version:
`woo-local-deps` once, `woo` with [values/k3d.yaml](values/k3d.yaml) for every tenant in `tenants/tenants.json`. It needs no cluster.

[charts/woo/values.yaml](charts/woo/values.yaml) and its schema describe every value. For an environment other than k3d, the main ones are:

- `tenant`, `image.registry` and `image.tag` (empty uses the chart's `appVersion`).
- `hosts.public` and `hosts.admin`. The chart builds `HTTP_HOST_TO_TENANT_MAPPING` and `TRUSTED_HOSTS` from them. `extraHostMappings` adds Host
  headers with a port.
- `env` for the configuration (a ConfigMap) and `existingSecret` for a Secret managed outside the chart, at least with `APP_SECRET` (exactly 32
  characters) and `DATABASE_ENCRYPTION_KEY`. Anything not set falls back to the `.env` defaults in the image.
- `gateway.parentRefs`: the Gateway the `HTTPRoute`s attach to.
- `components.<name>`: `enabled`, `replicas`, `resources` and more per component.

The chart's version is `0.0.0-dev` with `appVersion: dev`. A release would package it with the version of the images and push it next to them, so
a published chart pins its images:

```shell
helm package kube/charts/woo --version "$VERSION" --app-version "$VERSION"
helm push "woo-$VERSION.tgz" oci://ghcr.io/minvws/nl-rdo-woo-web-private/charts
```

There is no workflow for that yet.

## Registry credentials

The Woo images are private on `ghcr.io`, so the cluster node has to authenticate to pull them. `task kube:up` reuses the `ghcr.io` login of your host's Docker, so there is nothing to configure in the cluster itself.

1. Before creating the cluster, the task runs [scripts/ghcr-credential.sh](scripts/ghcr-credential.sh) twice, to resolve `GHCR_USERNAME` and `GHCR_TOKEN`.
2. The script looks up each value in this order:
   1. The `GHCR_USERNAME` or `GHCR_TOKEN` environment variable, if set and not empty.
   2. The credential helper for `ghcr.io` in your Docker config (`credHelpers`, falling back to `credsStore`, for example `osxkeychain` or `desktop`), queried through `docker-credential-<helper> get`.
   3. The base64-encoded `auths["ghcr.io"].auth` entry in your Docker config, when no helper is configured.

   The Docker config is read from `$DOCKER_CONFIG/config.json`, or `~/.docker/config.json` when `DOCKER_CONFIG` isn't set. If `jq` isn't installed on the host, the script runs it in the `utils` service from `compose.yml`.
3. k3d expands both variables in the `registries` section of [k3d-woo.yml](k3d-woo.yml) and writes the result into the node's `/etc/rancher/k3s/registries.yaml`. containerd uses it for every pull from `ghcr.io`, so pods need no `imagePullSecrets`.

If no credentials are found, `task kube:up` fails with `No ghcr.io credentials found`. Log in with a GitHub personal access token that has the `read:packages` scope:

```shell
docker login ghcr.io --username <github-username>
```

Or skip the Docker config and pass the credentials directly:

```shell
GHCR_USERNAME=<github-username> GHCR_TOKEN=<token> task kube:up
```

Keep in mind that:

- The credentials are copied into the node when the cluster is created. After rotating your token, run `task kube:reset` to apply the new one.
- The token is stored in plain text in the node container, so anyone with access to your Docker daemon can read it.
