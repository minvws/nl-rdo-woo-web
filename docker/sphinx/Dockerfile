FROM sphinxdoc/sphinx:8.2.3 AS base

WORKDIR /docs

COPY ./docs/requirements.txt /docs/requirements.txt

RUN pip3 install -r requirements.txt

# The sources come from the docs-src named context, so docs/ stays out of the main context and the PHP layers. Without
# bake: --build-context docs-src=./docs/gebruikershandleiding
FROM base AS build

ARG TENANT_ID

COPY --from=docs-src . /docs/gebruikershandleiding/

RUN SPHINX_TENANT="$TENANT_ID" sphinx-build -M html gebruikershandleiding /tmp/build --fail-on-warning

FROM scratch AS docs-files

COPY --from=build /tmp/build/html/ /

FROM nginxinc/nginx-unprivileged:1.31.7-alpine3.24 AS docs

COPY docker/static/default.conf /etc/nginx/conf.d/default.conf
COPY --from=docs-files / /usr/share/nginx/html/documentatie/
