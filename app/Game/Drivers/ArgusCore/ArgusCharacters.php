<?php

namespace App\Game\Drivers\ArgusCore;

use App\Game\Contracts\Characters;
use App\Game\Data\Character;
use App\Game\Data\GameAccount;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

/** A realm's characters database, read only. Deleted characters (kept by the server for restoring) are left out. */
class ArgusCharacters implements Characters
{
    public function __construct(private ConnectionInterface $db) {}

    private function query(): Builder
    {
        return $this->db->table('characters as c')
            ->leftJoin('guild_member as gm', 'gm.guid', '=', 'c.guid')
            ->leftJoin('guild as g', 'g.guildid', '=', 'gm.guildid')
            ->whereNull('c.deleteDate')
            ->select(['c.guid', 'c.name', 'c.race', 'c.class', 'c.gender', 'c.level', 'c.online', 'c.account', 'c.totalKills',
                'c.totaltime', 'c.money', 'c.zone', 'c.map', 'c.logout_time', 'g.guildid as guild_id', 'g.name as guild_name']);
    }

    private function make(object $row): Character
    {
        return new Character(
            guid: (int) $row->guid, name: (string) $row->name, race: (int) $row->race, class: (int) $row->class,
            gender: (int) $row->gender, level: (int) $row->level, online: (bool) $row->online, accountId: (int) $row->account,
            guildId: $row->guild_id !== null ? (int) $row->guild_id : null, guildName: $row->guild_name,
            kills: (int) $row->totalKills, playedSeconds: (int) $row->totaltime, money: (int) $row->money,
            zone: (int) $row->zone, map: (int) $row->map, lastSeen: (int) $row->logout_time ?: null,
        );
    }

    private function many(Builder $query): Collection
    {
        return $query->get()->map(fn ($row) => $this->make($row));
    }

    public function ofAccount(GameAccount $account): Collection
    {
        return $account->gameAccountIds ? $this->many($this->query()->whereIn('c.account', $account->gameAccountIds)->orderByDesc('c.level')) : collect();
    }

    public function find(int $guid): ?Character
    {
        $row = $this->query()->where('c.guid', $guid)->first();
        return $row ? $this->make($row) : null;
    }

    /** The server writes names as "Illidari" and compares them letter for letter: what was typed is put in that form. */
    private function nameForm(string $name): string
    {
        $name = trim($name);
        return mb_strtoupper(mb_substr($name, 0, 1)).mb_strtolower(mb_substr($name, 1));
    }

    public function findByName(string $name): ?Character
    {
        $row = $this->query()->where('c.name', $this->nameForm($name))->first();
        return $row ? $this->make($row) : null;
    }

    public function search(string $term, int $limit = 20): Collection
    {
        // "!" as the escape sign, named in the query: the same on every database, whatever its backslash setting
        $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $this->nameForm($term));
        return $term === '' ? collect() : $this->many($this->query()->whereRaw("c.name like ? escape '!'", [$term.'%'])->orderByDesc('c.level')->limit($limit));
    }

    public function top(string $by = 'level', int $limit = 50): Collection
    {
        $query = $this->query();
        match ($by) {
            'kills'  => $query->orderByDesc('c.totalKills'),
            'played' => $query->orderByDesc('c.totaltime'),
            default  => $query->orderByDesc('c.level')->orderByDesc('c.xp'),
        };
        return $this->many($query->limit($limit));
    }

    public function online(int $limit = 100): Collection
    {
        return $this->many($this->query()->where('c.online', 1)->orderByDesc('c.level')->limit($limit));
    }

    public function onlineCount(): int
    {
        return (int) $this->db->table('characters')->where('online', 1)->count();
    }

    public function total(): int
    {
        return (int) $this->db->table('characters')->whereNull('deleteDate')->count();
    }

    public function equipment(int $guid): array
    {
        return $this->db->table('character_inventory as ci')->join('item_instance as ii', 'ii.guid', '=', 'ci.item')
            ->where('ci.guid', $guid)->where('ci.bag', 0)->where('ci.slot', '<', 19)->orderBy('ci.slot')
            ->get(['ci.slot', 'ii.itemEntry'])
            ->map(fn ($row) => ['slot' => (int) $row->slot, 'item' => (int) $row->itemEntry, 'itemLevel' => null])->all();
    }

    public function skills(int $guid): array
    {
        return $this->db->table('character_skills')->where('guid', $guid)->orderByDesc('value')->get(['skill', 'value', 'max'])
            ->map(fn ($row) => ['skill' => (int) $row->skill, 'value' => (int) $row->value, 'max' => (int) $row->max])->all();
    }

    public function achievementCount(int $guid): int
    {
        return (int) $this->db->table('character_achievement')->where('guid', $guid)->count();
    }

    public function guild(int $id): ?array
    {
        $guild = $this->db->table('guild')->where('guildid', $id)->first();
        if (! $guild) {
            return null;
        }
        return [
            'id' => (int) $guild->guildid, 'name' => $guild->name, 'leader' => (int) $guild->leaderguid,
            'created' => (int) $guild->createdate, 'motd' => (string) $guild->motd,
            'members' => $this->many($this->query()->where('gm.guildid', $id)->orderBy('gm.rank')->orderByDesc('c.level')),
        ];
    }

    public function guilds(int $limit = 50): Collection
    {
        return $this->db->table('guild as g')->leftJoin('guild_member as gm', 'gm.guildid', '=', 'g.guildid')
            ->groupBy('g.guildid', 'g.name')->orderByRaw('COUNT(gm.guid) DESC')->limit($limit)
            ->get(['g.guildid', 'g.name', $this->db->raw('COUNT(gm.guid) as members')])
            ->map(fn ($row) => ['id' => (int) $row->guildid, 'name' => $row->name, 'members' => (int) $row->members]);
    }
}
