local taken = {}
for i, key in ipairs(KEYS) do
    if redis.call('EXISTS', key) == 1 then
        taken[#taken + 1] = i
    end
end
if #taken == 0 then
    for _, key in ipairs(KEYS) do
        redis.call('SET', key, ARGV[1], 'EX', ARGV[2])
    end
end
return taken
