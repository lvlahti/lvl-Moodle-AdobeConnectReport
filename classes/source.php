<?php
namespace local_connectattendance;
defined('MOODLE_INTERNAL') || die();

final class source {
    private $connection;
    private $cache;

    public function __construct(private bool $refresh, private int $now) {
        $this->cache = \cache::make('local_connectattendance', 'reports');
    }

    private function request(array $params): array {
        $this->connection ??= aconnect_login();
        if (!$this->connection->get_connection()) {
            throw new \RuntimeException();
        }
        $this->connection->create_request($params);
        $xml = simplexml_load_string($this->connection->_xmlresponse, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($xml === false || (string)$xml->status['code'] !== 'ok') {
            throw new \RuntimeException();
        }
        return $xml->xpath('//row');
    }

    private function remember(string $key, int $ttl, callable $loader): array {
        $item = $this->cache->get($key);
        if (!$this->refresh && $ttl && $item && $item[0]+$ttl > $this->now) {
            return $item[1];
        }
        $this->cache->delete($key);
        $data = $loader();
        if ($ttl) {
            $this->cache->set($key, [$this->now,$data]);
        }
        return $data;
    }

    public function sessions(int $sco, int $ttl): array {
        $key = 'rooms'.$sco;
        $list = $this->remember($key, $ttl, function() use ($sco) {
            $result = [];
            foreach ($this->request(['action'=>'report-meeting-sessions','sco-id'=>$sco]) as $r) {
                $a = strtotime((string)$r->{'date-created'});
                $raw = trim((string)$r->{'date-end'});
                $b = $raw === '' ? null : strtotime($raw);
                if (!$a || $b === false || ($b && $b < $a)) {
                    throw new \RuntimeException();
                }
                $id = hash('sha256', $sco.'|'.$r['asset-id'].'|'.$a);
                $result[$id] = ['sco'=>$sco,'a'=>$a,'b'=>$b,'n'=>(int)$r['num-participants']];
            }
            return $result;
        });
        foreach ($list as $s) {
            if (!$s['b']) {
                $this->cache->delete($key);
                break;
            }
        }
        return $list;
    }

    public function events(string $key, array $s, int $ttl): array {
        return $this->remember($key, $s['b'] ? $ttl : 0, function() use ($s) {
            $params = ['action'=>'report-bulk-consolidated-transactions',
                'filter-sco-id'=>$s['sco'],'filter-type'=>'meeting',
                'filter-gte-date-created'=>gmdate('Y-m-d\TH:i:sO',$s['a']-1)];
            if ($s['b']) {
                $params['filter-lte-date-closed'] = gmdate('Y-m-d\TH:i:sO',$s['b']+1);
            }
            return self::parse($this->request($params), $s, $this->now);
        });
    }

    public static function parse(array $rows, array $s, int $now): array {
        $data = [];
        $active = false;
        foreach ($rows as $r) {
            $login = mb_strtolower(trim((string)$r->login));
            $in = strtotime((string)$r->{'date-created'});
            $closed = trim((string)$r->{'date-closed'});
            $open = !$s['b'] && ((string)$r->status === 'in-progress' ||
                ($closed === '' && (string)$r->status === ''));
            $out = $open ? $now : strtotime($closed);
            if (!$in || !$out || $login === '' || $out < $in ||
                    (isset($r['sco-id']) && (int)$r['sco-id'] !== $s['sco'])) {
                throw new \RuntimeException();
            }
            if ($in < $s['a'] || $in > ($s['b'] ?: $now)) {
                continue;
            }
            $active = $active || $open;
            $data[$login][] = [$in,$out,$open];
        }
        if (!$data || (!$s['b'] && !$active) || count($data) < $s['n']) {
            throw new \RuntimeException();
        }
        return $data;
    }

    public function close(): void {
        if ($this->connection) {
            aconnect_logout($this->connection);
        }
    }
}
