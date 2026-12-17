# syntax=docker/dockerfile:1
# check=error=true

# Latest version of yq: https://hub.docker.com/r/mikefarah/yq/tags
FROM mikefarah/yq:4.54.3 AS yq

# Latest version of kubeconform: https://github.com/yannh/kubeconform/releases
FROM ghcr.io/yannh/kubeconform:v0.8.0 AS kubeconform

# Latest version of Alpine image: https://hub.docker.com/_/alpine/tags
FROM alpine:3.24.4

# Writable for every user, so helm and kubectl can keep their cache and config.
ENV HOME=/home

# Task repository: https://taskfile.dev/docs/installation#cloudsmith
ADD --checksum=sha256:ba20fb60492ecf172fb968f2f9078cb14552dc57609980cb747b5003e80612fd \
    https://dl.cloudsmith.io/public/task/task/rsa.4CC31F6ECC3EC01F.key \
    /etc/apk/keys/task@task-4CC31F6ECC3EC01F.rsa.pub

RUN echo "@task https://dl.cloudsmith.io/public/task/task/alpine/v$(cut -d. -f1,2 /etc/alpine-release)/main" >> /etc/apk/repositories \
    && apk add --no-cache --upgrade --no-progress \
        'ca-certificates>=20260909' \
        bash~=5.3 \
        curl~=8.23 \
        wget~=1.25 \
        jq~=1.8 \
        sed~=4.9 \
        tar~=1.35 \
        gzip~=1.15 \
        github-cli~=2.97 \
        task@task~=3.54 \
    && apk add --no-cache --upgrade --no-progress --virtual .usermod \
        shadow~=4.20 \
    && usermod --shell /bin/bash root \
    && for i in $(seq 500 1999); do echo "user:x:$i:$i::/home:/sbin/nologin"; done >> /etc/passwd \
    && chmod 1777 /home \
    && apk del .usermod

COPY --from=yq /usr/bin/yq /usr/local/bin/yq
COPY --from=kubeconform /kubeconform /usr/local/bin/kubeconform

ARG TARGETARCH

# Latest version of kubectl: https://dl.k8s.io/release/stable.txt
ARG KUBECTL_VERSION=v1.37.2
ARG KUBECTL_SHA256_AMD64=c04487523e7aa7d1493f7808174c899db93d7a9cf57531420cd76b9bd415f8f4
ARG KUBECTL_SHA256_ARM64=fcc16f63186659d9722014b7e02d5fdd2d4e669cb8c0ab66365d7d3b8ba03509

# Latest version of kubectx and kubens: https://github.com/ahmetb/kubectx/releases
ARG KUBECTX_VERSION=v0.11.0
ARG KUBECTX_SHA256_AMD64=08e031c54fbffb3f100e904e4eae94bba2730fedf4869921fda79e4d7a8f5d4c
ARG KUBECTX_SHA256_ARM64=1dac2072216689e773325cb7587b858ea7415706ebcf04e23bf80e7e70555340
ARG KUBENS_SHA256_AMD64=326c021c7b35468ed9a187b361198d0f22ae32828139c65eb6670c0d8301cc09
ARG KUBENS_SHA256_ARM64=37058abe82ef20c93b44f3dc8ca2382dbb95d416cec958fbf7b8f79f011be86c

# Latest version of Helm: https://github.com/helm/helm/releases
ARG HELM_VERSION=v4.3.2
ARG HELM_SHA256_AMD64=d1c0278d46beab79582d7e50f5b3dc206944ba8e577cde618513fd07daa53983
ARG HELM_SHA256_ARM64=df31cb61680ef728f82c770e5280dd565617bee6b039d37e85c677288be4bbb0

# Latest version of gum: https://github.com/charmbracelet/gum/releases
ARG GUM_VERSION=v2.0.2
ARG GUM_SHA256_AMD64=d842e06d93dbed90af48cb8dd10698db6f22e331fc40346bb37bbc753109edc2
ARG GUM_SHA256_ARM64=8ebf8b54ec1e8c81f2bb58b59ff9b70998186a4d11375f0cf357b80e0ccfa1d5

SHELL ["/bin/bash", "-eo", "pipefail", "-c"]

RUN case "${TARGETARCH}" in \
        amd64) RELEASE_ARCH=x86_64; KUBECTL_SHA256="${KUBECTL_SHA256_AMD64}"; KUBECTX_SHA256="${KUBECTX_SHA256_AMD64}"; KUBENS_SHA256="${KUBENS_SHA256_AMD64}"; HELM_SHA256="${HELM_SHA256_AMD64}"; GUM_SHA256="${GUM_SHA256_AMD64}" ;; \
        arm64) RELEASE_ARCH=arm64;  KUBECTL_SHA256="${KUBECTL_SHA256_ARM64}"; KUBECTX_SHA256="${KUBECTX_SHA256_ARM64}"; KUBENS_SHA256="${KUBENS_SHA256_ARM64}"; HELM_SHA256="${HELM_SHA256_ARM64}"; GUM_SHA256="${GUM_SHA256_ARM64}" ;; \
        *) echo "Unsupported architecture: ${TARGETARCH}" >&2; exit 1 ;; \
    esac \
    && curl -fsSLo /usr/local/bin/kubectl "https://dl.k8s.io/release/${KUBECTL_VERSION}/bin/linux/${TARGETARCH}/kubectl" \
    && echo "${KUBECTL_SHA256} */usr/local/bin/kubectl" | sha256sum -c - \
    && chmod +x /usr/local/bin/kubectl \
    && curl -fsSLo /tmp/kubectx.tar.gz "https://github.com/ahmetb/kubectx/releases/download/${KUBECTX_VERSION}/kubectx_${KUBECTX_VERSION}_linux_${RELEASE_ARCH}.tar.gz" \
    && echo "${KUBECTX_SHA256} */tmp/kubectx.tar.gz" | sha256sum -c - \
    && tar -xf /tmp/kubectx.tar.gz -C /usr/local/bin kubectx \
    && curl -fsSLo /tmp/kubens.tar.gz "https://github.com/ahmetb/kubectx/releases/download/${KUBECTX_VERSION}/kubens_${KUBECTX_VERSION}_linux_${RELEASE_ARCH}.tar.gz" \
    && echo "${KUBENS_SHA256} */tmp/kubens.tar.gz" | sha256sum -c - \
    && tar -xf /tmp/kubens.tar.gz -C /usr/local/bin kubens \
    && curl -fsSLo /tmp/helm.tar.gz "https://get.helm.sh/helm-${HELM_VERSION}-linux-${TARGETARCH}.tar.gz" \
    && echo "${HELM_SHA256} */tmp/helm.tar.gz" | sha256sum -c - \
    && tar -xf /tmp/helm.tar.gz -C /usr/local/bin --strip-components=1 "linux-${TARGETARCH}/helm" \
    && curl -fsSLo /tmp/gum.tar.gz "https://github.com/charmbracelet/gum/releases/download/${GUM_VERSION}/gum_${GUM_VERSION#v}_Linux_${RELEASE_ARCH}.tar.gz" \
    && echo "${GUM_SHA256} */tmp/gum.tar.gz" | sha256sum -c - \
    && tar -xf /tmp/gum.tar.gz -C /usr/local/bin --strip-components=1 "gum_${GUM_VERSION#v}_Linux_${RELEASE_ARCH}/gum" \
    && chmod +x /usr/local/bin/kubectx /usr/local/bin/kubens /usr/local/bin/helm /usr/local/bin/gum \
    && rm -rf /tmp/*

WORKDIR /workspace

CMD ["/bin/bash"]
