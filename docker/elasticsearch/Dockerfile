ARG ES_VERSION=8.19.0
FROM docker.elastic.co/elasticsearch/elasticsearch:${ES_VERSION}

# Polish stemming lives in the Stempel plugin; English and German analysis is built in.
RUN bin/elasticsearch-plugin install --batch analysis-stempel
