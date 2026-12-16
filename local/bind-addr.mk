# Host address published ports should use.
# cni0 exists only on a k3s node; pods reach the host there. A laptop falls back to loopback.
RIDER_BIND_ADDR := $(shell ip -4 -o addr show cni0 2>/dev/null | awk '{print $$4}' | cut -d/ -f1)
ifeq ($(RIDER_BIND_ADDR),)
RIDER_BIND_ADDR := 127.0.0.1
endif
export RIDER_BIND_ADDR
