#!/bin/sh
# Docker only, started in the background by docker-start.sh: the app runs a copy of the code (/app, made by
# docker-sync.sh), so a `git pull` in the project folder alone would change nothing until a restart. This watches the
# checkout's commit and syncs the new code in as soon as it changes, so any update script that only pulls is enough.
# No container restart: running jobs carry on. SX_WATCH_SECONDS: how often to look (default 20; 0 turns it off).
SRC="${SX_SRC:-/src}"
EVERY="${SX_WATCH_SECONDS:-20}"
[ "$EVERY" -gt 0 ] 2>/dev/null || exit 0

# The commit checked out in $SRC, read from .git directly (the image has no git): HEAD, its branch file, or packed-refs.
rev() {
    head=$(cat "$SRC/.git/HEAD" 2>/dev/null) || return 0
    case "$head" in
        ref:*)
            ref=${head#ref: }
            if [ -f "$SRC/.git/$ref" ]; then
                cat "$SRC/.git/$ref"
            else
                grep " $ref\$" "$SRC/.git/packed-refs" 2>/dev/null | cut -d' ' -f1
            fi ;;
        *) echo "$head" ;;
    esac
}

seen=$(rev)
while sleep "$EVERY"; do
    now=$(rev)
    if [ -n "$now" ] && [ "$now" != "$seen" ]; then
        sleep 3 # let the pull finish writing files
        if sh "$SRC/build/docker-sync.sh"; then
            echo "$(date '+%F %T') New code synced: ${seen:-?} -> $now"
            seen=$now
        fi
    fi
done
