#!/usr/bin/env bash

#
# Sets the release version in the tracked files carrying it: ext_emconf.php is
# what "composer ext:version" / "ext:archive:path" read to name the TER zip;
# guides.xml is what the rendered docs advertise as the current release.
#
# Usage: PREPARE_RELEASE.sh 13.1.5
#        EXT_VERSION=13.1.5 PREPARE_RELEASE.sh
#

set -euo pipefail

cd "$(git rev-parse --show-toplevel)"

# GNU sed (Linux) and BSD sed (macOS) disagree on the argument of -i,
# so files are edited through a temporary copy that works with both.
sed_in_place() {
  local expression="$1" file="$2" tmp
  tmp="$(mktemp "${file}.XXXXXX")"
  if ! sed "${expression}" "${file}" > "${tmp}"; then
    rm -f "${tmp}"
    return 1
  fi
  # Writing back through the existing file keeps its permissions.
  cat "${tmp}" > "${file}"
  rm -f "${tmp}"
}

readonly EMCONF='ext_emconf.php'
readonly GUIDES='Documentation/guides.xml'
version="${1:-${EXT_VERSION:-}}"

if [ -z "${version}" ]; then
  echo >&2 'No version given. Pass it as argument or in EXT_VERSION:'
  echo >&2 "  $(basename "$0") 13.1.5"
  exit 1
fi

previous="$(sed -n "s/.*'version' => '\([^']*\)'.*/\1/p" "${EMCONF}")"
sed_in_place "s/'version' => '[^']*'/'version' => '${version}'/" "${EMCONF}"
echo "${EMCONF}: ${previous} -> ${version}"

previous="$(sed -n 's/.*release="\([^"]*\)".*/\1/p' "${GUIDES}")"
sed_in_place "s/release=\"[^\"]*\"/release=\"${version}\"/" "${GUIDES}"
echo "${GUIDES}: ${previous} -> ${version}"

echo 'Commit this as "[Release] '"${version}"'", then tag it on the GitHub release page.'
